<?php

namespace App\Services\Payments;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class CamPayGateway
{
    private string $baseUrl;
    private string $username;
    private string $password;

    public function __construct(
        string $baseUrl = '',
        string $username = '',
        string $password = '',
    ) {
        $this->baseUrl = $baseUrl ?: (string) config('services.campay.base_url');
        $this->username = $username ?: (string) config('services.campay.username');
        $this->password = $password ?: (string) config('services.campay.password');
    }

    /**
     * @param  array{amount: string, currency: string, description: string, external_reference: string, redirect_url: string, failure_redirect_url: string, from: string, first_name: string, last_name: string, email: string, payment_options: string}  $data
     * @return array{link: string, reference: string}
     */
    public function getPaymentLink(array $data): array
    {
        $token = $this->fetchToken();

        $response = Http::withToken($token, 'Token')
            ->post("{$this->baseUrl}/api/get_payment_link/", $data);

        if (! $response->successful() || ! $response->json('link')) {
            throw new RuntimeException('CamPay getPaymentLink a échoué: '.$response->body());
        }

        return [
            'link' => (string) $response->json('link'),
            'reference' => (string) $response->json('reference'),
        ];
    }

    public function getTransactionStatus(string $reference): string
    {
        $token = $this->fetchToken();

        $response = Http::withToken($token, 'Token')
            ->get("{$this->baseUrl}/api/transaction/{$reference}/");

        if (! $response->successful()) {
            throw new RuntimeException('CamPay getTransactionStatus a échoué: '.$response->body());
        }

        return (string) $response->json('status');
    }

    /** Vérifie seulement que les identifiants sont acceptés (aucun paiement créé). */
    public function verifierAuthentification(): void
    {
        $this->fetchToken();
    }

    private function fetchToken(): string
    {
        $response = Http::post("{$this->baseUrl}/api/token/", [
            'username' => $this->username,
            'password' => $this->password,
        ]);

        if (! $response->successful() || ! $response->json('token')) {
            throw new RuntimeException('CamPay authentification échouée: '.$response->body());
        }

        return (string) $response->json('token');
    }
}
