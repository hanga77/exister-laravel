<?php

namespace App\Console\Commands;

use App\Services\Payments\CamPayGateway;
use App\Services\Payments\PayPalGateway;
use Illuminate\Console\Command;
use RuntimeException;

// Vérifie la configuration CamPay / PayPal et tente uniquement de s'authentifier :
// aucun paiement ni commande n'est créé. N'affiche jamais les secrets.
class DiagnostiquerPaiements extends Command
{
    protected $signature = 'paiements:diagnostic';

    protected $description = 'Vérifie que CamPay et PayPal sont configurés et acceptent nos identifiants';

    private int $problemes = 0;

    public function handle(): int
    {
        $this->line('CamPay (Mobile Money)');
        $this->verifierConfiguration('services.campay', ['base_url', 'username', 'password'], [
            'base_url' => 'CAMPAY_BASE_URL', 'username' => 'CAMPAY_USERNAME', 'password' => 'CAMPAY_PASSWORD',
        ]);
        $this->signalerSiDemo((string) config('services.campay.base_url'), 'demo.campay.net', "l'adresse de production indiquée dans votre espace CamPay");
        $this->verifierConnexion(fn () => app(CamPayGateway::class)->verifierAuthentification());

        $this->newLine();
        $this->line('PayPal');
        $this->verifierConfiguration('services.paypal', ['base_url', 'client_id', 'client_secret', 'webhook_id'], [
            'base_url' => 'PAYPAL_BASE_URL', 'client_id' => 'PAYPAL_CLIENT_ID', 'client_secret' => 'PAYPAL_CLIENT_SECRET', 'webhook_id' => 'PAYPAL_WEBHOOK_ID',
        ]);
        $this->signalerSiDemo((string) config('services.paypal.base_url'), 'sandbox', 'https://api-m.paypal.com');
        $this->verifierConnexion(fn () => app(PayPalGateway::class)->verifierAuthentification());

        $this->newLine();

        if ($this->problemes === 0) {
            $this->info('CamPay et PayPal acceptent nos identifiants.');

            return self::SUCCESS;
        }

        $this->error("{$this->problemes} problème(s) détecté(s). Après correction du .env : artisan optimize:clear, puis relancez ce diagnostic.");

        return self::FAILURE;
    }

    private function verifierConfiguration(string $prefixe, array $cles, array $variables): void
    {
        foreach ($cles as $cle) {
            if (filled(config("{$prefixe}.{$cle}"))) {
                $this->info("  ✓ {$variables[$cle]} est renseigné");
            } else {
                $this->problemes++;
                $this->error("  ✗ {$variables[$cle]} est vide dans le .env");
            }
        }
    }

    private function signalerSiDemo(string $url, string $marqueur, string $correction): void
    {
        if (str_contains($url, $marqueur)) {
            $this->warn("  ! Adresse de test ({$url}) : aucun vrai paiement ne sera encaissé. En production, utilisez {$correction}");
        }
    }

    private function verifierConnexion(callable $authentifier): void
    {
        try {
            $authentifier();
            $this->info('  ✓ Identifiants acceptés');
        } catch (RuntimeException $e) {
            $this->problemes++;
            $this->error('  ✗ Identifiants refusés : '.mb_strimwidth($e->getMessage(), 0, 200, '…'));
        }
    }
}
