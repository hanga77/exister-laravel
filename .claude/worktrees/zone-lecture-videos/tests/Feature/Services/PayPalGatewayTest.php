<?php

namespace Tests\Feature\Services;

use App\Services\Payments\PayPalGateway;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PayPalGatewayTest extends TestCase
{
    public function test_createOrder_retourne_l_identifiant_et_le_lien_d_approbation(): void
    {
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'fake-access-token'], 200),
            '*/v2/checkout/orders' => Http::response([
                'id' => 'ORDER-123',
                'links' => [
                    ['rel' => 'self', 'href' => 'https://api.sandbox.paypal.com/v2/checkout/orders/ORDER-123'],
                    ['rel' => 'approve', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=ORDER-123'],
                ],
            ], 201),
        ]);

        $gateway = app(PayPalGateway::class);

        $result = $gateway->createOrder([
            'amount' => '10.00',
            'currency' => 'EUR',
            'reference' => 'EXI-00000002',
            'return_url' => 'https://exister-org.com/dons/retour',
            'cancel_url' => 'https://exister-org.com/dons/retour',
        ]);

        $this->assertSame('ORDER-123', $result['order_id']);
        $this->assertSame('https://www.sandbox.paypal.com/checkoutnow?token=ORDER-123', $result['approve_url']);
    }

    public function test_captureOrder_retourne_le_statut(): void
    {
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'fake-access-token'], 200),
            '*/v2/checkout/orders/*/capture' => Http::response(['status' => 'COMPLETED'], 201),
        ]);

        $gateway = app(PayPalGateway::class);

        $this->assertSame('COMPLETED', $gateway->captureOrder('ORDER-123'));
    }

    public function test_verifyWebhookSignature_retourne_vrai_si_paypal_confirme(): void
    {
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'fake-access-token'], 200),
            '*/v1/notifications/verify-webhook-signature' => Http::response(['verification_status' => 'SUCCESS'], 200),
        ]);

        $gateway = app(PayPalGateway::class);

        $this->assertTrue($gateway->verifyWebhookSignature([
            'paypal-auth-algo' => 'SHA256withRSA',
            'paypal-cert-url' => 'https://api.paypal.com/cert',
            'paypal-transmission-id' => 'abc',
            'paypal-transmission-sig' => 'sig',
            'paypal-transmission-time' => '2026-08-03T00:00:00Z',
        ], '{"event_type":"PAYMENT.CAPTURE.COMPLETED"}'));
    }

    public function test_verifyWebhookSignature_retourne_faux_si_paypal_refuse(): void
    {
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'fake-access-token'], 200),
            '*/v1/notifications/verify-webhook-signature' => Http::response(['verification_status' => 'FAILURE'], 200),
        ]);

        $gateway = app(PayPalGateway::class);

        $this->assertFalse($gateway->verifyWebhookSignature([
            'paypal-auth-algo' => 'SHA256withRSA',
            'paypal-cert-url' => 'https://api.paypal.com/cert',
            'paypal-transmission-id' => 'abc',
            'paypal-transmission-sig' => 'bad-sig',
            'paypal-transmission-time' => '2026-08-03T00:00:00Z',
        ], '{"event_type":"PAYMENT.CAPTURE.COMPLETED"}'));
    }
}
