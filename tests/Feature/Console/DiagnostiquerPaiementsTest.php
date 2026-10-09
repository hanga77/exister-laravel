<?php

namespace Tests\Feature\Console;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DiagnostiquerPaiementsTest extends TestCase
{
    private function configurer(array $paypal = []): void
    {
        config([
            'services.campay' => ['base_url' => 'https://www.campay.net', 'username' => 'u', 'password' => 'p'],
            'services.paypal' => array_merge(['base_url' => 'https://api-m.paypal.com', 'client_id' => 'id', 'client_secret' => 'secret', 'webhook_id' => 'wh'], $paypal),
        ]);
    }

    public function test_tout_est_correct(): void
    {
        $this->configurer();
        Http::fake([
            '*/api/token/' => Http::response(['token' => 't'], 200),
            '*/v1/oauth2/token' => Http::response(['access_token' => 'a'], 200),
        ]);

        $this->artisan('paiements:diagnostic')
            ->expectsOutputToContain('CamPay et PayPal acceptent nos identifiants')
            ->assertSuccessful();

        Http::assertSentCount(2);
    }

    public function test_un_secret_paypal_vide_et_refuse_est_signale_sans_etre_affiche(): void
    {
        $this->configurer(['client_secret' => null]);
        Http::fake([
            '*/api/token/' => Http::response(['token' => 't'], 200),
            '*/v1/oauth2/token' => Http::response(['error' => 'invalid_client'], 401),
        ]);

        $this->artisan('paiements:diagnostic')
            ->expectsOutputToContain('PAYPAL_CLIENT_SECRET est vide')
            ->expectsOutputToContain('Identifiants refusés')
            ->doesntExpectOutputToContain('secret')
            ->assertFailed();
    }

    public function test_une_adresse_de_test_campay_est_signalee(): void
    {
        $this->configurer();
        config(['services.campay.base_url' => 'https://demo.campay.net']);
        Http::fake([
            '*/api/token/' => Http::response(['token' => 't'], 200),
            '*/v1/oauth2/token' => Http::response(['access_token' => 'a'], 200),
        ]);

        $this->artisan('paiements:diagnostic')->expectsOutputToContain('Adresse de test')->assertSuccessful();
    }

    public function test_une_adresse_injoignable_est_signalee_sans_planter(): void
    {
        $this->configurer();
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('Could not resolve host: api.campay.net'));

        $this->artisan('paiements:diagnostic')
            ->expectsOutputToContain('CamPay injoignable')
            ->expectsOutputToContain('PayPal injoignable')
            ->assertFailed();
    }
}
