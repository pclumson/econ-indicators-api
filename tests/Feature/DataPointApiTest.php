<?php

namespace Tests\Feature;

use App\Models\DataPoint;
use App\Models\Indicator;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DataPointApiTest extends TestCase
{
    use RefreshDatabase;

    private Indicator $cpi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cpi = Indicator::factory()->create(['code' => 'CPI']);
        foreach (['2024-01-01', '2024-02-01', '2024-03-01'] as $i => $date) {
            DataPoint::factory()->for($this->cpi)->create(['observed_on' => $date, 'value' => 100 + $i]);
        }
    }

    public function test_points_are_filtered_by_an_inclusive_date_range_and_ordered(): void
    {
        $this->getJson('/api/indicators/CPI/data-points')->assertOk()
            ->assertJsonPath('data.*.observed_on', ['2024-03-01', '2024-02-01', '2024-01-01']);

        $this->getJson('/api/indicators/CPI/data-points?from=2024-01-01&to=2024-02-01&order=asc')->assertOk()
            ->assertJsonPath('data.*.observed_on', ['2024-01-01', '2024-02-01'])
            ->assertJsonPath('data.0.value', '100.0000');
    }

    public function test_pagination_keeps_the_filters(): void
    {
        $response = $this->getJson('/api/indicators/CPI/data-points?from=2024-01-15&per_page=1')
            ->assertOk()->assertJsonPath('meta.total', 2)->assertJsonCount(1, 'data');

        $this->assertStringContainsString('from=2024-01-15', $response->json('links.next'));
    }

    public function test_csv_contains_the_whole_filtered_range(): void
    {
        $response = $this->get('/api/indicators/CPI/data-points.csv?from=2024-02-01')->assertOk()->assertDownload('CPI.csv');

        $this->assertStringStartsWith('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertSame("observed_on,value\n2024-02-01,101.0000\n2024-03-01,102.0000\n", $response->streamedContent());
        $this->getJson('/api/indicators/CPI/data-points.csv?from=bad')->assertJsonValidationErrors('from');
    }

    public function test_bad_filters_are_rejected(): void
    {
        $this->getJson('/api/indicators/CPI/data-points?from=yesterday&order=up&per_page=501')
            ->assertJsonValidationErrors(['from', 'order', 'per_page']);
        $this->getJson('/api/indicators/CPI/data-points?from=2024-02-01&to=2024-01-01')
            ->assertJsonValidationErrors('to');
    }

    public function test_a_point_can_be_created_updated_and_deleted(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $id = $this->postJson('/api/indicators/CPI/data-points', ['observed_on' => '2024-04-01', 'value' => '99999999999999.1234'])
            ->assertCreated()->assertJsonPath('data.observed_on', '2024-04-01')->json('data.id');

        $this->patchJson("/api/indicators/CPI/data-points/{$id}", ['value' => 1.5])
            ->assertOk()->assertJsonPath('data.value', '1.5000');
        $this->deleteJson("/api/indicators/CPI/data-points/{$id}")->assertNoContent();
        $this->assertDatabaseCount('data_points', 3);
    }

    public function test_dates_are_unique_per_indicator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Indicator::factory()->create(['code' => 'GDP']);
        $point = ['observed_on' => '2024-01-01', 'value' => 1];

        $this->postJson('/api/indicators/CPI/data-points', $point)->assertJsonValidationErrors('observed_on');
        $this->postJson('/api/indicators/GDP/data-points', $point)->assertCreated();
    }

    public function test_values_that_do_not_fit_the_column_are_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());

        foreach (['1.23456', '100000000000000', 'abc'] as $value) {
            $this->postJson('/api/indicators/CPI/data-points', ['observed_on' => '2024-05-01', 'value' => $value])
                ->assertJsonValidationErrors('value');
        }
    }

    public function test_a_point_is_not_reachable_through_another_indicator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Indicator::factory()->create(['code' => 'GDP']);
        $id = $this->cpi->dataPoints()->value('id');

        $this->getJson("/api/indicators/GDP/data-points/{$id}")->assertNotFound();
        $this->deleteJson("/api/indicators/GDP/data-points/{$id}")->assertNotFound();
    }
}
