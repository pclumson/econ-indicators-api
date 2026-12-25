<?php

namespace Tests\Feature;

use App\Models\DataPoint;
use App\Models\Indicator;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrowsePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_renders_without_data(): void
    {
        $this->get('/')->assertRedirect('/indicators');
        $this->get('/indicators')->assertOk()->assertSee('No indicators have been added yet.');
    }

    public function test_it_shows_the_chosen_series_and_range(): void
    {
        $cpi = Indicator::factory()->create(['code' => 'CPI', 'name' => 'Prices <b>']);
        DataPoint::factory()->for($cpi)->create(['observed_on' => '2024-01-01']);
        DataPoint::factory()->for($cpi)->create(['observed_on' => '2024-02-01']);

        $this->get('/indicators?indicator=CPI&from=2024-01-15&to=')->assertOk()
            ->assertSee('Prices <b>')->assertDontSee('Prices <b>', false)
            ->assertSee('2024-02-01')->assertDontSee('2024-01-01');
        $this->get('/indicators?indicator=NOPE')->assertNotFound();
    }

    public function test_the_chart_covers_the_whole_range_oldest_first(): void
    {
        $cpi = Indicator::factory()->create();
        for ($day = 0; $day < 60; $day++) {
            DataPoint::factory()->for($cpi)->create([
                'observed_on' => now()->setDate(2024, 1, 1)->addDays($day)->toDateString(),
                'value' => $day,
            ]);
        }

        $series = $this->get('/indicators?from=2024-01-02&page=2')->assertOk()->viewData('series');

        $this->assertCount(59, $series);
        $this->assertEquals(['2024-01-02', 1.0], $series->first());
        $this->assertEquals(['2024-02-29', 59.0], $series->last());
    }

    public function test_quick_ranges_count_back_from_the_newest_point_and_csv_keeps_the_range(): void
    {
        $cpi = Indicator::factory()->create(['code' => 'CPI']);
        DataPoint::factory()->for($cpi)->create(['observed_on' => '2020-02-29']);

        $this->get('/indicators?indicator=CPI&from=2019-02-28')->assertOk()
            ->assertViewHas('ranges', ['1 year' => '2019-02-28', '5 years' => '2015-02-28', '10 years' => '2010-02-28', 'All' => null])
            ->assertSeeInOrder(['aria-current="true"', '1 year', '5 years'], false)
            ->assertSee('/api/indicators/CPI/data-points.csv?from=2019-02-28', false);
    }

    public function test_a_bad_date_is_explained_next_to_its_field(): void
    {
        Indicator::factory()->create();

        $this->get('/indicators?from=nonsense')->assertOk()->assertSee('id="from-error"', false);
        $this->get('/indicators?indicator[]=x&from[]=x')->assertOk();
    }

    public function test_the_seeder_creates_over_ten_thousand_points_and_can_run_twice(): void
    {
        $this->seed(DatabaseSeeder::class);
        $count = DataPoint::count();
        $this->assertGreaterThan(10_000, $count);

        $this->seed(DatabaseSeeder::class);
        $this->assertSame($count, DataPoint::count());
    }
}
