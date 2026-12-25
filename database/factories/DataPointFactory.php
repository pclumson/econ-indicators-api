<?php

namespace Database\Factories;

use App\Models\DataPoint;
use App\Models\Indicator;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DataPoint> */
class DataPointFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'indicator_id' => Indicator::factory(),
            'observed_on' => fake()->unique()->date(),
            'value' => fake()->randomFloat(4, 0, 100),
        ];
    }
}
