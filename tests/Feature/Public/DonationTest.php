<?php

namespace Tests\Feature\Public;

use App\Enums\DonationChannel;
use App\Enums\DonationPledgeStatus;
use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Models\DonationPledge;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DonationTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_formulaire_de_don_s_affiche(): void
    {
        $this->get('/faire-un-don')
            ->assertOk()
            ->assertSee('Faire un don')
            ->assertSee('Mobile Money');
    }

    public function test_un_don_ponctuel_campay_cree_une_donation_pending_et_redirige_vers_campay(): void
    {
        Http::fake([
            '*/api/token/' => Http::response(['token' => 'fake-token'], 200),
            '*/api/get_payment_link/' => Http::response([
                'link' => 'https://demo.campay.net/pay/xyz',
                'reference' => 'CAMPAY-REF-9',
            ], 200),
        ]);

        $projet = Project::factory()->create(['is_published' => true]);

        $response = $this->post('/faire-un-don', [
            'donor_name' => 'Marie Curie',
            'donor_email' => 'marie@example.com',
            'donor_phone' => '+237600000000',
            'amount' => 5000,
            'channel' => DonationChannel::MobileMoney->value,
            'frequency' => 'once',
            'project_id' => $projet->id,
        ]);

        $response->assertRedirect('https://demo.campay.net/pay/xyz');

        $this->assertDatabaseHas('donations', [
            'donor_name' => 'Marie Curie',
            'amount' => '5000.00',
            'status' => DonationStatus::Pending->value,
            'channel' => DonationChannel::MobileMoney->value,
            'provider_reference' => 'CAMPAY-REF-9',
            'project_id' => $projet->id,
        ]);
    }

    public function test_un_don_mensuel_campay_cree_aussi_un_engagement(): void
    {
        Http::fake([
            '*/api/token/' => Http::response(['token' => 'fake-token'], 200),
            '*/api/get_payment_link/' => Http::response([
                'link' => 'https://demo.campay.net/pay/xyz',
                'reference' => 'CAMPAY-REF-10',
            ], 200),
        ]);

        $this->post('/faire-un-don', [
            'donor_name' => 'Marie Curie',
            'donor_email' => 'marie@example.com',
            'donor_phone' => '+237600000000',
            'amount' => 5000,
            'channel' => DonationChannel::MobileMoney->value,
            'frequency' => 'monthly',
        ]);

        $this->assertDatabaseCount('donation_pledges', 1);
        $engagement = DonationPledge::first();
        $this->assertSame('5000.00', $engagement->amount);
        $this->assertNotNull($engagement->next_reminder_at);

        $don = Donation::first();
        $this->assertTrue($don->pledge->is($engagement));
    }

    public function test_le_montant_minimum_est_valide(): void
    {
        $this->post('/faire-un-don', [
            'donor_name' => 'Marie Curie',
            'donor_email' => 'marie@example.com',
            'donor_phone' => '+237600000000',
            'amount' => 100,
            'channel' => DonationChannel::MobileMoney->value,
            'frequency' => 'once',
        ])->assertSessionHasErrors('amount');
    }

    public function test_la_page_de_retour_s_affiche(): void
    {
        $this->get('/dons/retour')->assertOk()->assertSee('confirmation');
    }

    public function test_un_don_ponctuel_paypal_cree_une_donation_pending_et_redirige_vers_paypal(): void
    {
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'fake-token'], 200),
            '*/v2/checkout/orders' => Http::response([
                'id' => 'ORDER-XYZ',
                'links' => [
                    ['rel' => 'approve', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=ORDER-XYZ'],
                ],
            ], 201),
        ]);

        $response = $this->post('/faire-un-don', [
            'donor_name' => 'Marie Curie',
            'donor_email' => 'marie@example.com',
            'donor_phone' => '+237600000000',
            'amount' => 20,
            'channel' => DonationChannel::Paypal->value,
            'frequency' => 'once',
        ]);

        $response->assertRedirect('https://www.sandbox.paypal.com/checkoutnow?token=ORDER-XYZ');

        $this->assertDatabaseHas('donations', [
            'donor_name' => 'Marie Curie',
            'amount' => '20.00',
            'currency' => 'EUR',
            'channel' => DonationChannel::Paypal->value,
            'provider_reference' => 'ORDER-XYZ',
        ]);
    }

    public function test_paypal_mensuel_est_refuse_sans_creer_aucun_don(): void
    {
        $response = $this->post('/faire-un-don', [
            'donor_name' => 'Marie Curie',
            'donor_email' => 'marie@example.com',
            'donor_phone' => '+237600000000',
            'amount' => 20,
            'channel' => DonationChannel::Paypal->value,
            'frequency' => 'monthly',
        ]);

        $response->assertSessionHasErrors('frequency');
        $this->assertDatabaseCount('donations', 0);
        $this->assertDatabaseCount('donation_pledges', 0);
    }

    public function test_une_adresse_campay_injoignable_affiche_un_message_sans_page_d_erreur(): void
    {
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('Could not resolve host: api.campay.net'));

        $response = $this->post('/faire-un-don', [
            'donor_name' => 'Marie Curie',
            'donor_email' => 'marie@example.com',
            'donor_phone' => '+237600000000',
            'amount' => 5000,
            'channel' => DonationChannel::MobileMoney->value,
            'frequency' => 'once',
        ]);

        $response->assertRedirect()->assertSessionHasErrors('amount');
        $this->assertDatabaseHas('donations', ['donor_name' => 'Marie Curie', 'status' => DonationStatus::Failed->value]);
    }

    public function test_un_echec_paypal_marque_le_don_echoue_sans_planter(): void
    {
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['error' => 'invalid_client'], 401),
        ]);

        $response = $this->post('/faire-un-don', [
            'donor_name' => 'Marie Curie',
            'donor_email' => 'marie@example.com',
            'donor_phone' => '+237600000000',
            'amount' => 20,
            'channel' => DonationChannel::Paypal->value,
            'frequency' => 'once',
        ]);

        $response->assertSessionHasErrors('amount');

        $this->assertDatabaseHas('donations', [
            'donor_name' => 'Marie Curie',
            'currency' => 'EUR',
            'status' => DonationStatus::Failed->value,
        ]);
    }

    public function test_un_echec_campay_marque_le_don_echoue_et_annule_l_engagement_sans_planter(): void
    {
        Http::fake([
            '*/api/token/' => Http::response(['detail' => 'invalid credentials'], 401),
        ]);

        $response = $this->post('/faire-un-don', [
            'donor_name' => 'Marie Curie',
            'donor_email' => 'marie@example.com',
            'donor_phone' => '+237600000000',
            'amount' => 5000,
            'channel' => DonationChannel::MobileMoney->value,
            'frequency' => 'monthly',
        ]);

        $response->assertSessionHasErrors('amount');

        $this->assertDatabaseHas('donations', [
            'donor_name' => 'Marie Curie',
            'status' => DonationStatus::Failed->value,
        ]);

        $this->assertDatabaseHas('donation_pledges', [
            'status' => DonationPledgeStatus::Cancelled->value,
        ]);
    }
}
