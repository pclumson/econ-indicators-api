<?php

namespace Tests\Feature;

use App\Models\DataPoint;
use App\Models\Indicator;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class IndicatorApiTest extends TestCase
{
    use RefreshDatabase;

    private const array VALID = ['code' => 'GDP', 'name' => 'Gross Domestic Product', 'unit' => 'USD', 'frequency' => 'quarterly'];

    public function test_anyone_can_list_and_read_indicators(): void
    {
        Indicator::factory()->create(['code' => 'UNRATE']);
        Indicator::factory()->create(['code' => 'CPI']);

        $this->getJson('/api/indicators')->assertOk()->assertJsonPath('data.*.code', ['CPI', 'UNRATE']);
        $this->getJson('/api/indicators/CPI')->assertOk()->assertJsonPath('data.code', 'CPI');
        $this->getJson('/api/indicators/NOPE')->assertNotFound();
    }

    /** @return array<string, array{string, string}> */
    public static function writeRoutes(): array
    {
        return [
            'create indicator' => ['POST', '/api/indicators'],
            'replace indicator' => ['PUT', '/api/indicators/CPI'],
            'update indicator' => ['PATCH', '/api/indicators/CPI'],
            'delete indicator' => ['DELETE', '/api/indicators/CPI'],
            'create point' => ['POST', '/api/indicators/CPI/data-points'],
            'update point' => ['PATCH', '/api/indicators/CPI/data-points/1'],
            'delete point' => ['DELETE', '/api/indicators/CPI/data-points/1'],
            'revoke token' => ['DELETE', '/api/tokens/current'],
        ];
    }

    #[DataProvider('writeRoutes')]
    public function test_writes_require_a_token(string $method, string $uri): void
    {
        $indicator = Indicator::factory()->create(['code' => 'CPI']);
        DataPoint::factory()->for($indicator)->create(['id' => 1]);

        // No Accept header on purpose: this must be a JSON 401, not a login redirect.
        $this->call($method, $uri)->assertUnauthorized()->assertJsonStructure(['message']);

        $this->assertDatabaseCount('indicators', 1);
        $this->assertDatabaseCount('data_points', 1);
    }

    public function test_an_indicator_can_be_created_updated_and_deleted(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/indicators', self::VALID)->assertCreated()->assertJsonPath('data.code', 'GDP');
        $this->patchJson('/api/indicators/GDP', ['name' => 'Renamed'])->assertOk()->assertJsonPath('data.name', 'Renamed');
        $this->putJson('/api/indicators/GDP', self::VALID)->assertOk()->assertJsonPath('data.name', self::VALID['name']);
        $this->putJson('/api/indicators/GDP', ['name' => 'Incomplete'])->assertUnprocessable();

        DataPoint::factory()->for(Indicator::sole())->create();
        $this->deleteJson('/api/indicators/GDP')->assertNoContent();
        $this->assertDatabaseEmpty('indicators');
        $this->assertDatabaseEmpty('data_points');
    }

    public function test_invalid_indicators_are_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Indicator::factory()->create(['code' => 'GDP']);

        $this->postJson('/api/indicators', self::VALID)->assertJsonValidationErrors('code');
        $this->postJson('/api/indicators', ['code' => 'a/b', 'frequency' => 'hourly'])
            ->assertJsonValidationErrors(['code', 'name', 'unit', 'frequency']);
    }
}
