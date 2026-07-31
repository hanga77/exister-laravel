<?php

namespace App\Http\Controllers\Webhooks;

use App\Actions\ConfirmDonation;
use App\Http\Controllers\Controller;
use App\Models\Donation;
use App\Services\Payments\CamPayGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CamPayWebhookController extends Controller
{
    public function __invoke(Request $request, CamPayGateway $campay, ConfirmDonation $confirmDonation): JsonResponse
    {
        $reference = (string) $request->input('reference');

        $donation = Donation::where('provider_reference', $reference)->first();

        if (! $donation) {
            return response()->json(['message' => 'unknown reference'], 404);
        }

        // On ne fait jamais confiance au statut envoyé par le webhook lui-même :
        // on relit toujours le statut réel directement auprès de CamPay.
        $realStatus = $campay->getTransactionStatus($reference);

        $confirmDonation->handle($donation, $realStatus);

        return response()->json(['message' => 'received']);
    }
}
