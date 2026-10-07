<?php

namespace Database\Factories;

use App\Models\Center;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Center>
 */
class CenterFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company().' - Foyer',
            'city' => fake()->city(),
            'description' => fake()->paragraph(),
            'residents_count' => fake()->numberBetween(10, 80),
            'manager_name' => fake()->name(),
        ];
    }
}
