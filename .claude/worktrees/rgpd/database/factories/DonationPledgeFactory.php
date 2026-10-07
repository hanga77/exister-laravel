<?php

namespace Database\Factories;

use App\Enums\DonationChannel;
use App\Enums\DonationPledgeStatus;
use App\Models\DonationPledge;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DonationPledge>
 */
class DonationPledgeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'donor_name' => fake()->name(),
            'donor_email' => fake()->safeEmail(),
            'donor_phone' => fake()->phoneNumber(),
            'amount' => fake()->randomElement([1000, 5000, 10000]),
            'currency' => 'XAF',
            'channel' => DonationChannel::MobileMoney,
            'status' => DonationPledgeStatus::Active,
            'next_reminder_at' => now()->addMonthNoOverflow(),
        ];
    }
}
