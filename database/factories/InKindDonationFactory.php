<?php

namespace Database\Factories;

use App\Models\InKindDonation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InKindDonation>
 */
class InKindDonationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'donor_name' => fake()->name(),
            'description' => fake()->words(3, true),
            'quantity' => fake()->numberBetween(1, 100).' kg',
            'received_at' => now()->toDateString(),
        ];
    }
}
