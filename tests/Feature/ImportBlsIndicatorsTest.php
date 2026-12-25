<?php

namespace Tests\Feature;

use App\Models\DataPoint;
use App\Models\Indicator;
use Database\Seeders\IndicatorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ImportBlsIndicatorsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-25');
        Http::preventStrayRequests();
    }

    /** @return array<string, mixed> */
    private function response(Request $request, string $value = '101.5'): array
    {
        $row = fn (string $period, string $value) => [
            'year' => $request['endyear'], 'period' => $period, 'value' => $value, 'footnotes' => [[]],
        ];

        return ['status' => 'REQUEST_SUCCEEDED', 'message' => [], 'Results' => ['series' => array_map(fn (string $id) => [
            'seriesID' => $id,
            'data' => [$row('M13', '999'), $row('M10', '-'), $row('M02', $value), $row('M01', '100')],
        ], $request['seriesid'])]];
    }

    public function test_it_replaces_synthetic_data_and_the_seeder_leaves_it_alone(): void
    {
        $this->seed(IndicatorSeeder::class);
        $gdpPoints = Indicator::firstWhere('code', 'GDP')?->dataPoints()->count();
        Http::fake(fn (Request $request) => Http::response($this->response($request)));

        $this->artisan('indicators:import')->assertSuccessful();
        $this->seed(IndicatorSeeder::class);

        $cpi = Indicator::where('code', 'CPI')->sole();
        $this->assertSame('U.S. Bureau of Labor Statistics, series CUSR0000SA0, retrieved 2026-12-25', $cpi->source);
        $this->assertSame(
            ['2006-01-01', '2006-02-01', '2016-01-01', '2016-02-01', '2026-01-01', '2026-02-01'],
            $cpi->dataPoints()->orderBy('observed_on')->pluck('observed_on')->all(),
        );
        $this->assertSame($gdpPoints, Indicator::firstWhere('code', 'GDP')?->dataPoints()->count());

        $years = Http::recorded()->map(fn (array $pair) => [$pair[0]['startyear'], $pair[0]['endyear']])->all();
        $this->assertSame([['2017', '2026'], ['2007', '2016'], ['2000', '2006']], $years);
    }

    public function test_a_second_run_applies_revisions_in_place(): void
    {
        $value = '101.5';
        Http::fake(function (Request $request) use (&$value) {
            return Http::response($this->response($request, $value));
        });

        $this->artisan('indicators:import')->assertSuccessful();
        $before = DataPoint::orderBy('id')->pluck('id')->all();
        $value = '102.25';
        $this->artisan('indicators:import')->assertSuccessful();

        $this->assertSame($before, DataPoint::orderBy('id')->pluck('id')->all());
        $this->assertSame('102.2500', DataPoint::where('observed_on', '2026-02-01')->firstOrFail()->value);
    }

    public function test_any_failure_leaves_the_data_untouched(): void
    {
        $cpi = Indicator::factory()->create(['code' => 'CPI', 'source' => 'Before']);
        DataPoint::factory()->for($cpi)->create();
        $mode = 'refused';
        Http::fake(function (Request $request) use (&$mode) {
            $body = $this->response($request);

            return match (true) {
                $mode === 'refused' => Http::response(['status' => 'REQUEST_NOT_PROCESSED', 'message' => ['Daily limit reached'], 'Results' => []]),
                $mode === 'server error' => Http::response('oops', 500),
                // Only the oldest years of one series are missing.
                $request['startyear'] === '2000' => Http::response(data_set($body, 'Results.series.2.data', [])),
                default => Http::response($body),
            };
        });

        $this->artisan('indicators:import')->expectsOutputToContain('Daily limit reached')->assertFailed();
        foreach (['server error', 'partly empty'] as $mode) {
            $this->artisan('indicators:import')->expectsOutputToContain('Nothing was imported.')->assertFailed();
        }

        $this->assertSame('Before', $cpi->refresh()->source);
        $this->assertDatabaseCount('indicators', 1);
        $this->assertDatabaseCount('data_points', 1);
    }
}
