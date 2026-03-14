<?php

namespace Database\Factories;

use App\Models\SensorData;
use Illuminate\Database\Eloquent\Factories\Factory;

class SensorDataFactory extends Factory
{
    protected $model = SensorData::class;

    public function definition(): array
    {
        $avgValue = $this->faker->randomFloat(2, 50, 300);

        return [
            'parameter_code' => $this->faker->randomElement(['SO2', 'NOx', 'O2', 'PM', 'Hg', 'CO2', 'Laju_alir']),
            'stack_id' => (string) $this->faker->numberBetween(1, 10),
            'avg_value' => $avgValue,
            'min_value' => $avgValue - $this->faker->randomFloat(2, 0, 10),
            'max_value' => $avgValue + $this->faker->randomFloat(2, 0, 10),
            'count' => $this->faker->numberBetween(10, 100),
            'waktu' => $this->faker->dateTimeBetween('-1 week', 'now'),
            'sent_to_cems' => false,
            'sent_to_klhk' => null,
        ];
    }

    public function so2(): self
    {
        return $this->state(fn (array $attributes) => [
            'parameter_code' => 'SO2',
            'avg_value' => $this->faker->randomFloat(2, 100, 200),
        ]);
    }

    public function forStack(string $stackId): self
    {
        return $this->state(fn (array $attributes) => [
            'stack_id' => $stackId,
        ]);
    }

    public function sentToCems(): self
    {
        return $this->state(fn (array $attributes) => [
            'sent_to_cems' => true,
            'sent_to_klhk' => 'pending',
        ]);
    }

    public function recent(): self
    {
        return $this->state(fn (array $attributes) => [
            'waktu' => now()->subMinutes(5),
        ]);
    }
}
