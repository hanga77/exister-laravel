<?php

namespace App\Console\Commands;

use App\Actions\ConfirmPayment;
use App\Enums\DonationChannel;
use App\Enums\DonationStatus;
use App\Enums\MembershipStatus;
use App\Models\Donation;
use App\Models\Membership;
use App\Services\Payments\CamPayGateway;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class RecheckPendingCamPayDonations extends Command
{
    protected $signature = 'donations:recheck-pending-campay';

    protected $description = "Revérifie auprès de CamPay les dons et adhésions en attente depuis plus de 2 minutes, au cas où le webhook n'est jamais arrivé.";

    public function handle(CamPayGateway $campay, ConfirmPayment $confirmPayment): int
    {
        $donations = Donation::query()
            ->where('channel', DonationChannel::MobileMoney)
            ->where('status', DonationStatus::Pending)
            ->whereNotNull('provider_reference')
            ->where('created_at', '<=', now()->subMinutes(2))
            ->get();

        foreach ($donations as $donation) {
            $this->recheck($campay, $confirmPayment, $donation, $donation->provider_reference, $donation->id, 'don');
        }

        $memberships = Membership::query()
            ->where('channel', DonationChannel::MobileMoney)
            ->where('status', MembershipStatus::Pending)
            ->whereNotNull('provider_reference')
            ->where('created_at', '<=', now()->subMinutes(2))
            ->get();

        foreach ($memberships as $membership) {
            $this->recheck($campay, $confirmPayment, $membership, $membership->provider_reference, $membership->id, 'adhésion');
        }

        return self::SUCCESS;
    }

    private function recheck(CamPayGateway $campay, ConfirmPayment $confirmPayment, Donation|Membership $payment, string $reference, int $id, string $label): void
    {
        try {
            $status = $campay->getTransactionStatus($reference);
            $confirmPayment->handle($payment, $status);
        } catch (Throwable $e) {
            Log::warning("Échec de la revérification CamPay pour un(e) {$label} en attente.", [
                'id' => $id,
                'provider_reference' => $reference,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
