<?php

namespace Tests\Feature\Services;

use App\Services\Payments\CamPayGateway;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CamPayGatewayTest extends TestCase
{
    public function test_getPaymentLink_retourne_le_lien_et_la_reference(): void
    {
        Http::fake([
            '*/api/token/' => Http::response(['token' => 'fake-token-123'], 200),
            '*/api/get_payment_link/' => Http::response([
                'link' => 'https://demo.campay.net/pay/abc123',
                'reference' => 'CAMPAY-REF-1',
            ], 200),
        ]);

        $gateway = app(CamPayGateway::class);

        $result = $gateway->getPaymentLink([
            'amount' => '5000',
            'currency' => 'XAF',
            'description' => 'Don Exister',
            'external_reference' => 'EXI-00000001',
            'redirect_url' => 'https://exister-org.com/dons/retour',
            'failure_redirect_url' => 'https://exister-org.com/dons/retour',
            'from' => '+237600000000',
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'email' => 'jean@example.com',
            'payment_options' => 'MOMO,OM',
        ]);

        $this->assertSame('https://demo.campay.net/pay/abc123', $result['link']);
        $this->assertSame('CAMPAY-REF-1', $result['reference']);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://demo.campay.net/api/token/'
                && $request['username'] === config('services.campay.username');
        });

        Http::assertSent(function ($request) {
            return $request->url() === 'https://demo.campay.net/api/get_payment_link/'
                && $request->hasHeader('Authorization', 'Token fake-token-123')
                && $request['amount'] === '5000';
        });
    }

    public function test_getTransactionStatus_retourne_le_statut(): void
    {
        Http::fake([
            '*/api/token/' => Http::response(['token' => 'fake-token-123'], 200),
            '*/api/transaction/*' => Http::response(['status' => 'SUCCESSFUL'], 200),
        ]);

        $gateway = app(CamPayGateway::class);

        $this->assertSame('SUCCESSFUL', $gateway->getTransactionStatus('CAMPAY-REF-1'));

        Http::assertSent(function ($request) {
            return $request->url() === 'https://demo.campay.net/api/transaction/CAMPAY-REF-1/'
                && $request->hasHeader('Authorization', 'Token fake-token-123');
        });
    }

    public function test_getPaymentLink_leve_une_exception_si_le_jeton_echoue(): void
    {
        Http::fake([
            '*/api/token/' => Http::response(['detail' => 'invalid credentials'], 401),
        ]);

        $gateway = app(CamPayGateway::class);

        $this->expectException(\RuntimeException::class);

        $gateway->getPaymentLink([
            'amount' => '5000',
            'currency' => 'XAF',
            'description' => 'Don',
            'external_reference' => 'EXI-1',
            'redirect_url' => 'https://example.com',
            'failure_redirect_url' => 'https://example.com',
            'from' => '+237600000000',
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'email' => 'jean@example.com',
            'payment_options' => 'MOMO,OM',
        ]);
    }
}
