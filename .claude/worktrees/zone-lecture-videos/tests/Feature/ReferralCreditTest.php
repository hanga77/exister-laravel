<?php

namespace Tests\Feature;

use App\Enums\ReferralCreditStatus;
use App\Models\Membership;
use App\Models\ReferralCredit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReferralCreditTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_credit_de_parrainage_a_un_statut_disponible_par_defaut(): void
    {
        $credit = ReferralCredit::factory()->create();

        $this->assertSame(ReferralCreditStatus::Available, $credit->status);
        $this->assertSame('1000.00', $credit->amount);
    }

    public function test_un_credit_appartient_a_un_parrain_et_un_filleul(): void
    {
        $parrain = User::factory()->create();
        $filleul = User::factory()->create();
        $credit = ReferralCredit::factory()->create([
            'referrer_id' => $parrain->id,
            'referred_user_id' => $filleul->id,
        ]);

        $this->assertTrue($credit->referrer->is($parrain));
        $this->assertTrue($credit->referredUser->is($filleul));
    }

    public function test_un_credit_consomme_reference_l_adhesion_qu_il_a_couverte(): void
    {
        $parrain = User::factory()->create();
        $adhesion = Membership::factory()->for($parrain)->create();
        $credit = ReferralCredit::factory()->create([
            'referrer_id' => $parrain->id,
            'status' => ReferralCreditStatus::Consumed,
            'membership_id' => $adhesion->id,
        ]);

        $this->assertTrue($credit->membership->is($adhesion));
    }

    public function test_un_utilisateur_a_plusieurs_adhesions_et_credits_de_parrainage(): void
    {
        $parrain = User::factory()->create();
        Membership::factory()->for($parrain)->count(2)->create();
        ReferralCredit::factory()->create(['referrer_id' => $parrain->id]);

        $this->assertCount(2, $parrain->memberships);
        $this->assertCount(1, $parrain->referralCredits);
    }

    public function test_une_adhesion_a_un_canal_et_une_reference_prestataire(): void
    {
        $adhesion = Membership::factory()->create([
            'channel' => 'mobile_money',
            'provider_reference' => 'CAMPAY-MEMBERSHIP-1',
        ]);

        $this->assertSame(\App\Enums\DonationChannel::MobileMoney, $adhesion->channel);
        $this->assertSame('CAMPAY-MEMBERSHIP-1', $adhesion->provider_reference);
    }
}
