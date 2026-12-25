<?php

namespace Database\Factories;

use App\Enums\Frequency;
use App\Models\Indicator;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Indicator> */
class IndicatorFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->regexify('[A-Z]{4}[0-9]{4}'),
            'name' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'unit' => 'Percent',
            'frequency' => Frequency::Monthly,
            'source' => 'Test',
        ];
    }
}
