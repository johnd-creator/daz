<?php

namespace Database\Factories;

use App\Models\Cerobong;
use App\Models\Parameter;
use Illuminate\Database\Eloquent\Factories\Factory;

class ParameterFactory extends Factory
{
    protected $model = Parameter::class;

    public function definition(): array
    {
        return [
            'code' => $this->faker->randomElement(['SO2', 'NOx', 'O2', 'PM', 'Hg', 'CO2', 'Laju_alir']),
            'parameter_code' => null,
            'legacy_normalization_enabled' => false,
            'legacy_normalize_formula' => null,
            'legacy_maintenance_enabled' => false,
            'name' => $this->faker->words(3, true),
            'threshold' => $this->faker->randomFloat(2, 0, 1000),
            'unit' => $this->faker->randomElement(['mg/Nm³', '%', 'm³/s']),
            'formula' => null,
            'normalize' => null,
            'adjust' => null,
            'constant' => null,
            'correction' => false,
            'color' => null,
            'status' => 'active',
            'cerobong_id' => Cerobong::factory(),
        ];
    }

    public function so2(): self
    {
        return $this->state(fn (array $attributes) => [
            'code' => 'SO2',
            'name' => 'Sulfur Dioxide',
            'threshold' => 550.00,
            'unit' => 'mg/Nm³',
        ]);
    }

    public function nox(): self
    {
        return $this->state(fn (array $attributes) => [
            'code' => 'NOx',
            'name' => 'Nitrogen Oxides',
            'threshold' => 400.00,
            'unit' => 'mg/Nm³',
        ]);
    }

    public function o2(): self
    {
        return $this->state(fn (array $attributes) => [
            'code' => 'O2',
            'name' => 'Oxygen',
            'threshold' => 20.00,
            'unit' => '%',
        ]);
    }

    public function active(): self
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'active',
        ]);
    }

    public function inactive(): self
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'inactive',
        ]);
    }
}
