<?php

namespace App\Console\Commands;

use App\Enums\Frequency;
use App\Models\DataPoint;
use App\Models\Indicator;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Each imported indicator mirrors its BLS series: revised values are updated and
 * points BLS does not publish, including synthetic ones, are removed.
 */
class ImportBlsIndicators extends Command
{
    // Version 1 needs no key and allows 25 requests a day, 10 years per request.
    private const string URL = 'https://api.bls.gov/publicAPI/v1/timeseries/data/';

    private const int YEARS_PER_REQUEST = 10;

    private const int FIRST_YEAR = 2000;

    /** BLS series => code, name, unit. All monthly and seasonally adjusted. */
    private const array SERIES = [
        'CUSR0000SA0' => ['CPI', 'Consumer Price Index', 'Index 1982-1984=100'],
        'LNS14000000' => ['UNRATE', 'Unemployment Rate', 'Percent'],
        'CES0000000001' => ['PAYEMS', 'Total Nonfarm Payrolls', 'Thousands of persons'],
    ];

    protected $signature = 'indicators:import';

    protected $description = 'Import CPI, unemployment and payrolls from the U.S. Bureau of Labor Statistics';

    public function handle(): int
    {
        // Everything is fetched before anything is written.
        try {
            $series = $this->fetchAll();
        } catch (ConnectionException|RequestException|RuntimeException $e) {
            $this->error("Nothing was imported. {$e->getMessage()}");

            return self::FAILURE;
        }

        DB::transaction(function () use ($series) {
            foreach ($series as $id => $values) {
                $this->store($id, $values);
            }
        });

        return self::SUCCESS;
    }

    /** @return array<string, array<string, string>> values by date, by series */
    private function fetchAll(): array
    {
        $all = [];

        // Counting back from this year means every request covers years that have data,
        // so an empty series always signals a problem.
        for ($end = now()->year; $end >= self::FIRST_YEAR; $end -= self::YEARS_PER_REQUEST) {
            $start = max(self::FIRST_YEAR, $end - self::YEARS_PER_REQUEST + 1);

            foreach ($this->fetch($start, $end) as $id => $values) {
                $all[$id] = ($all[$id] ?? []) + $values;
            }
        }

        return $all;
    }

    /** @return array<string, array<string, string>> */
    private function fetch(int $start, int $end): array
    {
        $response = Http::timeout(30)
            ->retry(2, 1000)
            ->post(self::URL, [
                'seriesid' => array_keys(self::SERIES),
                'startyear' => (string) $start,
                'endyear' => (string) $end,
            ]);

        $returned = $response->collect('Results.series')->keyBy('seriesID');
        $result = [];

        foreach (array_keys(self::SERIES) as $id) {
            $values = [];

            foreach ($returned[$id]['data'] ?? [] as $row) {
                // Skips annual averages (M13) and months without a figure ("-").
                if (preg_match('/^M(0[1-9]|1[0-2])$/', $row['period'], $month) && is_string($row['value']) && is_numeric($row['value'])) {
                    $values["{$row['year']}-{$month[1]}-01"] = $row['value'];
                }
            }

            if ($response->json('status') !== 'REQUEST_SUCCEEDED' || $values === []) {
                $details = implode(' ', (array) $response->json('message'));

                throw new RuntimeException("BLS returned no usable data for {$id}, {$start}-{$end}. {$details}");
            }

            $result[$id] = $values;
        }

        return $result;
    }

    /** @param array<string, string> $values */
    private function store(string $id, array $values): void
    {
        [$code, $name, $unit] = self::SERIES[$id];

        $indicator = Indicator::updateOrCreate(['code' => $code], [
            'name' => $name,
            'description' => 'Monthly, seasonally adjusted. BLS.gov cannot vouch for the data or analyses '
                .'derived from these data after the data have been retrieved from BLS.gov.',
            'unit' => $unit,
            'frequency' => Frequency::Monthly,
            'source' => "U.S. Bureau of Labor Statistics, series {$id}, retrieved ".now()->toDateString(),
        ]);

        $indicator->dataPoints()->whereNotIn('observed_on', array_keys($values))->delete();

        DataPoint::upsert(
            array_map(fn (string $date, string $value) => [
                'indicator_id' => $indicator->id,
                'observed_on' => $date,
                'value' => $value,
            ], array_keys($values), $values),
            ['indicator_id', 'observed_on'],
            ['value'],
        );

        $this->info(sprintf('%s: %d points, latest %s', $code, count($values), $indicator->dataPoints()->max('observed_on')));
    }
}
