<?php

namespace App\Http\Controllers\Webhooks;

use App\Actions\ConfirmDonation;
use App\Enums\DonationStatus;
use App\Http\Controllers\Controller;
use App\Models\Donation;
use App\Services\Payments\PayPalGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PayPalWebhookController extends Controller
{
    public function __invoke(Request $request, PayPalGateway $paypal, ConfirmDonation $confirmDonation): JsonResponse
    {
        $headers = [
            'paypal-auth-algo' => $request->header('paypal-auth-algo', ''),
            'paypal-cert-url' => $request->header('paypal-cert-url', ''),
            'paypal-transmission-id' => $request->header('paypal-transmission-id', ''),
            'paypal-transmission-sig' => $request->header('paypal-transmission-sig', ''),
            'paypal-transmission-time' => $request->header('paypal-transmission-time', ''),
        ];

        if (! $paypal->verifyWebhookSignature($headers, $request->getContent())) {
            return response()->json(['message' => 'invalid signature'], 403);
        }

        $orderId = (string) $request->input('resource.id');

        $donation = Donation::where('provider_reference', $orderId)->first();

        if (! $donation) {
            return response()->json(['message' => 'unknown reference'], 404);
        }

        // PayPal livre les webhooks au moins une fois : si ce don est déjà confirmé,
        // on ne retente pas la capture (déjà effectuée, PayPal renverrait une erreur
        // ORDER_ALREADY_CAPTURED) — on court-circuite avant tout appel mutant.
        if ($donation->status === DonationStatus::Successful) {
            return response()->json(['message' => 'already confirmed']);
        }

        $status = $paypal->captureOrder($orderId);
        $realStatus = $status === 'COMPLETED' ? 'SUCCESSFUL' : 'FAILED';

        $confirmDonation->handle($donation, $realStatus);

        return response()->json(['message' => 'received']);
    }
}
