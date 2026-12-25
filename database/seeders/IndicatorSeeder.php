<?php

namespace Database\Seeders;

use App\Enums\Frequency;
use App\Models\DataPoint;
use App\Models\Indicator;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Seeds SYNTHETIC series: the indicators are real, the numbers are a repeatable
 * random walk and must not be used as economic data.
 */
class IndicatorSeeder extends Seeder
{
    private const string SOURCE = 'Synthetic demo data';

    private const string START = '2000-01-01';

    private const string END = '2025-12-31';

    public function run(): void
    {
        mt_srand(42);

        // code, name, unit, frequency, start value, drift per step, noise per step, floor
        $series = [
            ['GDP', 'Gross Domestic Product', 'Billions of dollars', Frequency::Quarterly, 10000, 180, 90, 0],
            ['CPI', 'Consumer Price Index', 'Index 1982-1984=100', Frequency::Monthly, 169, 0.48, 0.4, 0],
            ['UNRATE', 'Unemployment Rate', 'Percent', Frequency::Monthly, 4, 0, 0.15, 2],
            ['PAYEMS', 'Total Nonfarm Payrolls', 'Thousands of persons', Frequency::Monthly, 131000, 90, 150, 0],
            ['ICSA', 'Initial Jobless Claims', 'Number', Frequency::Weekly, 290000, 0, 6000, 150000],
            ['FEDFUNDS', 'Federal Funds Effective Rate', 'Percent', Frequency::Daily, 5.5, 0, 0.03, 0],
            ['DGS10', '10-Year Treasury Yield', 'Percent', Frequency::Daily, 6.5, 0, 0.05, 0.5],
        ];

        foreach ($series as [$code, $name, $unit, $frequency, $value, $drift, $noise, $floor]) {
            // Never overwrite imported or hand-entered series with made-up numbers.
            if (Indicator::where('code', $code)->where('source', '!=', self::SOURCE)->exists()) {
                continue;
            }

            $indicator = Indicator::updateOrCreate(['code' => $code], [
                'name' => $name,
                'description' => "Synthetic demo series for {$name}.",
                'unit' => $unit,
                'frequency' => $frequency,
                'source' => self::SOURCE,
            ]);

            $rows = [];
            $end = CarbonImmutable::parse(self::END);

            for ($date = CarbonImmutable::parse(self::START); $date <= $end; $date = $this->next($date, $frequency)) {
                $value = max($floor, $value + $drift + $noise * mt_rand(-1000, 1000) / 1000);
                $rows[] = [
                    'indicator_id' => $indicator->id,
                    'observed_on' => $date->toDateString(),
                    'value' => round($value, 4),
                ];
            }

            foreach (array_chunk($rows, 1000) as $chunk) {
                DataPoint::upsert($chunk, ['indicator_id', 'observed_on'], ['value']);
            }
        }
    }

    private function next(CarbonImmutable $date, Frequency $frequency): CarbonImmutable
    {
        return match ($frequency) {
            Frequency::Daily => $date->addDay(),
            Frequency::Weekly => $date->addWeek(),
            Frequency::Monthly => $date->addMonth(),
            Frequency::Quarterly => $date->addMonths(3),
            Frequency::Annual => $date->addYear(),
        };
    }
}
