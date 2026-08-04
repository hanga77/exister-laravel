<?php

namespace App\Http\Controllers\Webhooks;

use App\Actions\ConfirmPayment;
use App\Http\Controllers\Controller;
use App\Models\Donation;
use App\Models\Membership;
use App\Services\Payments\CamPayGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CamPayWebhookController extends Controller
{
    public function __invoke(Request $request, CamPayGateway $campay, ConfirmPayment $confirmPayment): JsonResponse
    {
        $reference = (string) $request->input('reference');

        $payment = Donation::where('provider_reference', $reference)->first()
            ?? Membership::where('provider_reference', $reference)->first();

        if (! $payment) {
            return response()->json(['message' => 'unknown reference'], 404);
        }

        // On ne fait jamais confiance au statut envoyé par le webhook lui-même :
        // on relit toujours le statut réel directement auprès de CamPay.
        $realStatus = $campay->getTransactionStatus($reference);

        $confirmPayment->handle($payment, $realStatus);

        return response()->json(['message' => 'received']);
    }
}
