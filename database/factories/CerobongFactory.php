<?php

namespace Database\Factories;

use App\Models\Cerobong;
use Illuminate\Database\Eloquent\Factories\Factory;

class CerobongFactory extends Factory
{
    protected $model = Cerobong::class;

    public function definition(): array
    {
        return [
            'code' => 'CB'.str_pad((string) $this->faker->numberBetween(1, 99), 2, '0', STR_PAD_LEFT),
            'name' => 'Cerobong Unit '.$this->faker->numberBetween(1, 10),
            'stack_id' => (string) $this->faker->numberBetween(1, 10),
            'status' => $this->faker->randomElement(['active', 'maintenance', 'broken']),
            'send_to_klhk' => true,
            'maintenance_from' => $this->faker->boolean() ? $this->faker->dateTimeBetween('-1 week', 'now') : null,
            'maintenance_to' => $this->faker->boolean() ? $this->faker->dateTimeBetween('now', '+1 week') : null,
            'description' => $this->faker->optional()->sentence(),
        ];
    }

    public function active(): self
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'active',
            'maintenance_from' => null,
            'maintenance_to' => null,
        ]);
    }

    public function maintenance(): self
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'maintenance',
            'maintenance_from' => now()->subDays(7),
            'maintenance_to' => now()->addDays(7),
        ]);
    }
}
