<?php

namespace Database\Factories;

use App\Enums\ReferralCreditStatus;
use App\Models\ReferralCredit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReferralCredit>
 */
class ReferralCreditFactory extends Factory
{
    public function definition(): array
    {
        return [
            'referrer_id' => User::factory(),
            'referred_user_id' => User::factory(),
            'amount' => 1000,
            'status' => ReferralCreditStatus::Available,
        ];
    }
}
