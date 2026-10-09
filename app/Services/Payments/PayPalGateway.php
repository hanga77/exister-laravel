<?php

namespace App\Services\Payments;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PayPalGateway
{
    private string $baseUrl;
    private string $clientId;
    private string $clientSecret;
    private string $webhookId;

    public function __construct(
        string $baseUrl = '',
        string $clientId = '',
        string $clientSecret = '',
        string $webhookId = '',
    ) {
        $this->baseUrl = $baseUrl ?: (string) config('services.paypal.base_url');
        $this->clientId = $clientId ?: (string) config('services.paypal.client_id');
        $this->clientSecret = $clientSecret ?: (string) config('services.paypal.client_secret');
        $this->webhookId = $webhookId ?: (string) config('services.paypal.webhook_id');
    }

    /**
     * @param  array{amount: string, currency: string, reference: string, return_url: string, cancel_url: string}  $data
     * @return array{order_id: string, approve_url: string}
     */
    public function createOrder(array $data): array
    {
        $token = $this->fetchAccessToken();

        $response = $this->envoyer(fn () => Http::withToken($token)->post("{$this->baseUrl}/v2/checkout/orders", [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => $data['reference'],
                'amount' => [
                    'currency_code' => $data['currency'],
                    'value' => $data['amount'],
                ],
            ]],
            'application_context' => [
                'return_url' => $data['return_url'],
                'cancel_url' => $data['cancel_url'],
            ],
        ]));

        if (! $response->successful()) {
            throw new RuntimeException('PayPal createOrder a échoué: '.$response->body());
        }

        $approveUrl = collect($response->json('links'))->firstWhere('rel', 'approve')['href'] ?? null;

        if (! $approveUrl) {
            throw new RuntimeException('PayPal createOrder: lien approve absent de la réponse.');
        }

        return [
            'order_id' => (string) $response->json('id'),
            'approve_url' => (string) $approveUrl,
        ];
    }

    public function captureOrder(string $orderId): string
    {
        $token = $this->fetchAccessToken();

        $response = $this->envoyer(fn () => Http::withToken($token)->post("{$this->baseUrl}/v2/checkout/orders/{$orderId}/capture"));

        if (! $response->successful()) {
            throw new RuntimeException('PayPal captureOrder a échoué: '.$response->body());
        }

        return (string) $response->json('status');
    }

    /**
     * @param  array<string, string>  $headers
     */
    public function verifyWebhookSignature(array $headers, string $rawBody): bool
    {
        $token = $this->fetchAccessToken();

        $response = $this->envoyer(fn () => Http::withToken($token)->post("{$this->baseUrl}/v1/notifications/verify-webhook-signature", [
            'auth_algo' => $headers['paypal-auth-algo'] ?? '',
            'cert_url' => $headers['paypal-cert-url'] ?? '',
            'transmission_id' => $headers['paypal-transmission-id'] ?? '',
            'transmission_sig' => $headers['paypal-transmission-sig'] ?? '',
            'transmission_time' => $headers['paypal-transmission-time'] ?? '',
            'webhook_id' => $this->webhookId,
            'webhook_event' => json_decode($rawBody, true),
        ]));

        return $response->successful() && $response->json('verification_status') === 'SUCCESS';
    }

    /** Vérifie seulement que les identifiants sont acceptés (aucun paiement créé). */
    public function verifierAuthentification(): void
    {
        $this->fetchAccessToken();
    }

    private function fetchAccessToken(): string
    {
        $response = $this->envoyer(fn () => Http::asForm()
            ->withBasicAuth($this->clientId, $this->clientSecret)
            ->post("{$this->baseUrl}/v1/oauth2/token", ['grant_type' => 'client_credentials']));

        if (! $response->successful() || ! $response->json('access_token')) {
            throw new RuntimeException('PayPal authentification échouée: '.$response->body());
        }

        return (string) $response->json('access_token');
    }

    /**
     * Une adresse injoignable (DNS, coupure réseau) lève ConnectionException, qui n'est pas
     * une RuntimeException : sans conversion, le donateur obtiendrait une page d'erreur 500
     * au lieu du message « service momentanément indisponible ».
     */
    private function envoyer(callable $requete): Response
    {
        try {
            return $requete();
        } catch (ConnectionException $e) {
            throw new RuntimeException('PayPal injoignable ('.$this->baseUrl.') : '.$e->getMessage(), 0, $e);
        }
    }
}
