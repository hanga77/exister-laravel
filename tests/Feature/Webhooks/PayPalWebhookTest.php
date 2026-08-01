<?php

namespace Tests\Feature\Webhooks;

use App\Enums\DonationChannel;
use App\Enums\DonationStatus;
use App\Models\Donation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PayPalWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_webhook_capture_et_confirme_le_don_apres_verification_de_signature(): void
    {
        $don = Donation::factory()->create([
            'provider_reference' => 'ORDER-ABC',
            'status' => DonationStatus::Pending,
            'channel' => DonationChannel::Paypal,
        ]);

        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'fake-token'], 200),
            '*/v1/notifications/verify-webhook-signature' => Http::response(['verification_status' => 'SUCCESS'], 200),
            '*/v2/checkout/orders/*/capture' => Http::response(['status' => 'COMPLETED'], 201),
        ]);

        $this->postJson(
            '/webhooks/paypal',
            ['event_type' => 'CHECKOUT.ORDER.APPROVED', 'resource' => ['id' => 'ORDER-ABC']],
            [
                'paypal-auth-algo' => 'SHA256withRSA',
                'paypal-cert-url' => 'https://api.paypal.com/cert',
                'paypal-transmission-id' => 'abc',
                'paypal-transmission-sig' => 'sig',
                'paypal-transmission-time' => '2026-08-03T00:00:00Z',
            ]
        )->assertOk();

        $this->assertSame(DonationStatus::Successful, $don->fresh()->status);
    }

    public function test_le_webhook_rejette_une_signature_invalide(): void
    {
        $don = Donation::factory()->create([
            'provider_reference' => 'ORDER-DEF',
            'status' => DonationStatus::Pending,
            'channel' => DonationChannel::Paypal,
        ]);

        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'fake-token'], 200),
            '*/v1/notifications/verify-webhook-signature' => Http::response(['verification_status' => 'FAILURE'], 200),
        ]);

        $this->postJson(
            '/webhooks/paypal',
            ['event_type' => 'CHECKOUT.ORDER.APPROVED', 'resource' => ['id' => 'ORDER-DEF']],
            ['paypal-transmission-sig' => 'invalide']
        )->assertForbidden();

        $this->assertSame(DonationStatus::Pending, $don->fresh()->status);
    }

    public function test_une_livraison_dupliquee_du_webhook_ne_retente_pas_la_capture(): void
    {
        $don = Donation::factory()->create([
            'provider_reference' => 'ORDER-DEJA-CAPTUREE',
            'status' => DonationStatus::Successful,
            'paid_at' => now()->subHour(),
            'channel' => DonationChannel::Paypal,
        ]);

        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'fake-token'], 200),
            '*/v1/notifications/verify-webhook-signature' => Http::response(['verification_status' => 'SUCCESS'], 200),
            '*/v2/checkout/orders/*/capture' => Http::response(['message' => 'ORDER_ALREADY_CAPTURED'], 422),
        ]);

        $this->postJson(
            '/webhooks/paypal',
            ['event_type' => 'CHECKOUT.ORDER.APPROVED', 'resource' => ['id' => 'ORDER-DEJA-CAPTUREE']],
            [
                'paypal-auth-algo' => 'SHA256withRSA',
                'paypal-cert-url' => 'https://api.paypal.com/cert',
                'paypal-transmission-id' => 'abc',
                'paypal-transmission-sig' => 'sig',
                'paypal-transmission-time' => '2026-08-03T00:00:00Z',
            ]
        )->assertOk();

        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/capture'));
    }
}
