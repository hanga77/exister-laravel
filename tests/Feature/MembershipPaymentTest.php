<?php

namespace Tests\Feature;

use App\Enums\MembershipStatus;
use App\Enums\ReferralCreditStatus;
use App\Models\Membership;
use App\Models\ReferralCredit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MembershipPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_formulaire_de_paiement_d_adhesion_s_affiche(): void
    {
        $membre = User::factory()->create();

        $this->actingAs($membre)->get('/mon-compte/adhesion/payer')
            ->assertOk()
            ->assertSee('cotisation');
    }

    public function test_un_visiteur_non_connecte_ne_peut_pas_payer_une_adhesion(): void
    {
        $this->get('/mon-compte/adhesion/payer')->assertRedirect('/connexion');
    }

    public function test_un_paiement_mobile_money_sans_credit_cree_une_adhesion_pending_et_redirige_vers_campay(): void
    {
        Http::fake([
            '*/api/token/' => Http::response(['token' => 'fake-token'], 200),
            '*/api/get_payment_link/' => Http::response([
                'link' => 'https://demo.campay.net/pay/membership',
                'reference' => 'CAMPAY-MEMBERSHIP-1',
            ], 200),
        ]);

        $membre = User::factory()->create(['phone' => '+237600000000']);

        $response = $this->actingAs($membre)->post('/mon-compte/adhesion/payer', [
            'amount' => 3000,
            'channel' => 'mobile_money',
        ]);

        $response->assertRedirect('https://demo.campay.net/pay/membership');

        $this->assertDatabaseHas('memberships', [
            'user_id' => $membre->id,
            'amount' => '3000.00',
            'currency' => 'XAF',
            'channel' => 'mobile_money',
            'status' => MembershipStatus::Pending->value,
            'provider_reference' => 'CAMPAY-MEMBERSHIP-1',
        ]);
    }

    public function test_un_credit_disponible_couvrant_tout_le_montant_evite_l_appel_au_prestataire(): void
    {
        Http::fake();
        Mail::fake();

        $membre = User::factory()->create();
        ReferralCredit::factory()->create([
            'referrer_id' => $membre->id,
            'amount' => 3000,
            'status' => ReferralCreditStatus::Available,
        ]);

        $response = $this->actingAs($membre)->post('/mon-compte/adhesion/payer', [
            'amount' => 3000,
            'channel' => 'mobile_money',
        ]);

        Http::assertNothingSent();
        $response->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('memberships', [
            'user_id' => $membre->id,
            'status' => MembershipStatus::Active->value,
        ]);
        $this->assertDatabaseHas('referral_credits', [
            'referrer_id' => $membre->id,
            'status' => ReferralCreditStatus::Consumed->value,
        ]);
    }

    public function test_un_credit_partiel_reduit_le_montant_envoye_au_prestataire(): void
    {
        Http::fake([
            '*/api/token/' => Http::response(['token' => 'fake-token'], 200),
            '*/api/get_payment_link/' => Http::response([
                'link' => 'https://demo.campay.net/pay/membership',
                'reference' => 'CAMPAY-MEMBERSHIP-2',
            ], 200),
        ]);

        $membre = User::factory()->create(['phone' => '+237600000000']);
        ReferralCredit::factory()->create([
            'referrer_id' => $membre->id,
            'amount' => 1000,
            'status' => ReferralCreditStatus::Available,
        ]);

        $this->actingAs($membre)->post('/mon-compte/adhesion/payer', [
            'amount' => 3000,
            'channel' => 'mobile_money',
        ]);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'get_payment_link')
                && $request['amount'] === '2000.00';
        });

        $this->assertDatabaseHas('referral_credits', [
            'referrer_id' => $membre->id,
            'status' => ReferralCreditStatus::Consumed->value,
        ]);
    }

    public function test_le_surplus_de_credit_reste_disponible_pour_la_prochaine_fois(): void
    {
        Http::fake();

        $membre = User::factory()->create();
        ReferralCredit::factory()->count(3)->create([
            'referrer_id' => $membre->id,
            'amount' => 1000,
            'status' => ReferralCreditStatus::Available,
        ]);

        $this->actingAs($membre)->post('/mon-compte/adhesion/payer', [
            'amount' => 2000,
            'channel' => 'mobile_money',
        ]);

        $this->assertSame(2, ReferralCredit::where('referrer_id', $membre->id)->where('status', ReferralCreditStatus::Consumed)->count());
        $this->assertSame(1, ReferralCredit::where('referrer_id', $membre->id)->where('status', ReferralCreditStatus::Available)->count());
    }

    public function test_un_credit_disponible_n_est_pas_applique_a_un_paiement_paypal(): void
    {
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'fake-token'], 200),
            '*/v2/checkout/orders' => Http::response([
                'id' => 'ORDER-MEMBERSHIP-1',
                'links' => [
                    ['rel' => 'approve', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=ORDER-MEMBERSHIP-1'],
                ],
            ], 201),
        ]);

        $membre = User::factory()->create();
        ReferralCredit::factory()->create([
            'referrer_id' => $membre->id,
            'amount' => 1000,
            'status' => ReferralCreditStatus::Available,
        ]);

        $response = $this->actingAs($membre)->post('/mon-compte/adhesion/payer', [
            'amount' => 20,
            'channel' => 'paypal',
        ]);

        $response->assertRedirect('https://www.sandbox.paypal.com/checkoutnow?token=ORDER-MEMBERSHIP-1');

        $this->assertDatabaseHas('referral_credits', [
            'referrer_id' => $membre->id,
            'status' => ReferralCreditStatus::Available->value,
        ]);
        $this->assertDatabaseHas('memberships', [
            'user_id' => $membre->id,
            'currency' => 'EUR',
            'amount' => '20.00',
        ]);
    }

    public function test_un_renouvellement_anticipe_prolonge_depuis_la_date_d_expiration_en_cours(): void
    {
        Http::fake();

        $membre = User::factory()->create();
        ReferralCredit::factory()->create([
            'referrer_id' => $membre->id,
            'amount' => 3000,
            'status' => ReferralCreditStatus::Available,
        ]);
        $expirationActuelle = now()->addMonths(3)->startOfDay();
        Membership::factory()->for($membre)->create([
            'status' => MembershipStatus::Active,
            'started_at' => now()->subMonths(9),
            'expires_at' => $expirationActuelle,
        ]);

        $this->actingAs($membre)->post('/mon-compte/adhesion/payer', [
            'amount' => 3000,
            'channel' => 'mobile_money',
        ]);

        $nouvelleAdhesion = Membership::where('status', MembershipStatus::Active)
            ->orderByDesc('id')
            ->first();

        $this->assertTrue($nouvelleAdhesion->started_at->equalTo($expirationActuelle));
        $this->assertTrue($nouvelleAdhesion->expires_at->equalTo($expirationActuelle->copy()->addYear()));
    }

    public function test_un_echec_campay_apres_consommation_partielle_du_credit_le_restaure_disponible(): void
    {
        Http::fake([
            '*/api/token/' => Http::response(['detail' => 'invalid credentials'], 401),
        ]);

        $membre = User::factory()->create(['phone' => '+237600000000']);
        $credit = ReferralCredit::factory()->create([
            'referrer_id' => $membre->id,
            'amount' => 1000,
            'status' => ReferralCreditStatus::Available,
        ]);

        $this->actingAs($membre)->post('/mon-compte/adhesion/payer', [
            'amount' => 3000,
            'channel' => 'mobile_money',
        ]);

        $this->assertSame(ReferralCreditStatus::Available, $credit->fresh()->status);
        $this->assertNull($credit->fresh()->membership_id);
        $this->assertDatabaseCount('memberships', 0);
    }
}
