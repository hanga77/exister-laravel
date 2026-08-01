<?php

namespace App\Console\Commands;

use App\Actions\ConfirmDonation;
use App\Enums\DonationChannel;
use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Services\Payments\CamPayGateway;
use Illuminate\Console\Command;

class RecheckPendingCamPayDonations extends Command
{
    protected $signature = 'donations:recheck-pending-campay';

    protected $description = "Revérifie auprès de CamPay les dons en attente depuis plus de 2 minutes, au cas où le webhook n'est jamais arrivé.";

    public function handle(CamPayGateway $campay, ConfirmDonation $confirmDonation): int
    {
        $donations = Donation::query()
            ->where('channel', DonationChannel::MobileMoney)
            ->where('status', DonationStatus::Pending)
            ->whereNotNull('provider_reference')
            ->where('created_at', '<=', now()->subMinutes(2))
            ->get();

        foreach ($donations as $donation) {
            $status = $campay->getTransactionStatus($donation->provider_reference);
            $confirmDonation->handle($donation, $status);
        }

        return self::SUCCESS;
    }
}
