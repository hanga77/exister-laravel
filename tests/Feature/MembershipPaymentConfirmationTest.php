<?php

namespace Tests\Feature;

use App\Actions\ConfirmPayment;
use App\Enums\MembershipStatus;
use App\Enums\ReferralCreditStatus;
use App\Models\Membership;
use App\Models\ReferralCredit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MembershipPaymentConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_une_adhesion_confirmee_passe_au_statut_actif(): void
    {
        Mail::fake();
        $adhesion = Membership::factory()->create(['status' => MembershipStatus::Pending]);

        app(ConfirmPayment::class)->handle($adhesion, 'SUCCESSFUL');

        $this->assertSame(MembershipStatus::Active, $adhesion->fresh()->status);
    }

    public function test_une_adhesion_deja_active_n_est_pas_retraitee(): void
    {
        Mail::fake();
        $adhesion = Membership::factory()->create(['status' => MembershipStatus::Active]);
        $expiresAtOriginal = $adhesion->expires_at;

        app(ConfirmPayment::class)->handle($adhesion, 'SUCCESSFUL');

        $this->assertTrue($adhesion->fresh()->expires_at->equalTo($expiresAtOriginal));
        Mail::assertNothingSent();
    }

    public function test_la_premiere_adhesion_active_d_un_filleul_cree_un_credit_pour_le_parrain(): void
    {
        Mail::fake();
        $parrain = User::factory()->create();
        $filleul = User::factory()->create(['referred_by' => $parrain->id]);
        $adhesion = Membership::factory()->for($filleul)->create(['status' => MembershipStatus::Pending]);

        app(ConfirmPayment::class)->handle($adhesion, 'SUCCESSFUL');

        $this->assertDatabaseHas('referral_credits', [
            'referrer_id' => $parrain->id,
            'referred_user_id' => $filleul->id,
            'amount' => '1000.00',
            'status' => ReferralCreditStatus::Available->value,
        ]);
    }

    public function test_un_renouvellement_ne_cree_pas_un_second_credit(): void
    {
        Mail::fake();
        $parrain = User::factory()->create();
        $filleul = User::factory()->create(['referred_by' => $parrain->id]);
        Membership::factory()->for($filleul)->create(['status' => MembershipStatus::Active]);
        $renouvellement = Membership::factory()->for($filleul)->create(['status' => MembershipStatus::Pending]);

        app(ConfirmPayment::class)->handle($renouvellement, 'SUCCESSFUL');

        $this->assertDatabaseCount('referral_credits', 0);
    }

    public function test_une_adhesion_sans_parrain_ne_cree_aucun_credit(): void
    {
        Mail::fake();
        $adhesion = Membership::factory()->create(['status' => MembershipStatus::Pending]);

        app(ConfirmPayment::class)->handle($adhesion, 'SUCCESSFUL');

        $this->assertDatabaseCount('referral_credits', 0);
    }

    public function test_une_adhesion_confirmee_envoie_un_email_de_confirmation(): void
    {
        Mail::fake();
        $membre = User::factory()->create();
        $adhesion = Membership::factory()->for($membre)->create(['status' => MembershipStatus::Pending]);

        app(ConfirmPayment::class)->handle($adhesion, 'SUCCESSFUL');

        Mail::assertSent(\App\Mail\MembershipConfirmed::class, function (\App\Mail\MembershipConfirmed $mail) use ($adhesion, $membre) {
            return $mail->hasTo($membre->email) && $mail->membership->is($adhesion);
        });
    }

    public function test_une_adhesion_deja_active_n_envoie_pas_un_second_email(): void
    {
        Mail::fake();
        $adhesion = Membership::factory()->create(['status' => MembershipStatus::Active]);

        app(ConfirmPayment::class)->handle($adhesion, 'SUCCESSFUL');

        Mail::assertNothingSent();
    }

    public function test_un_paiement_d_adhesion_echoue_restaure_le_credit_de_parrainage_consomme(): void
    {
        Mail::fake();
        $adhesion = Membership::factory()->create(['status' => MembershipStatus::Pending]);
        $credit = ReferralCredit::factory()->create([
            'status' => ReferralCreditStatus::Consumed,
            'membership_id' => $adhesion->id,
        ]);

        app(ConfirmPayment::class)->handle($adhesion, 'FAILED');

        $credit->refresh();
        $this->assertSame(ReferralCreditStatus::Available, $credit->status);
        $this->assertNull($credit->membership_id);
        $this->assertSame(MembershipStatus::Pending, $adhesion->fresh()->status);
    }
}
