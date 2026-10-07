<?php

namespace Database\Factories;

use App\Models\Donation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Donation>
 */
class DonationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference' => 'EXI-' . fake()->unique()->numerify('########'),
            'donor_name' => fake()->name(),
            'donor_email' => fake()->safeEmail(),
            'donor_phone' => fake()->phoneNumber(),
            'amount' => fake()->randomElement([1000, 5000, 10000, 25000]),
            'channel' => \App\Enums\DonationChannel::MobileMoney,
            'status' => \App\Enums\DonationStatus::Successful,
            'paid_at' => now(),
        ];
    }
}
