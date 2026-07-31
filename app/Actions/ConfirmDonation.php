<?php

namespace App\Actions;

use App\Enums\DonationStatus;
use App\Models\Donation;

class ConfirmDonation
{
    public function handle(Donation $donation, string $providerStatus): void
    {
        if ($donation->status === DonationStatus::Successful) {
            // Déjà confirmé : ne rien refaire (idempotence webhook/filet de sécurité).
            return;
        }

        $donation->status = match ($providerStatus) {
            'SUCCESSFUL' => DonationStatus::Successful,
            'FAILED' => DonationStatus::Failed,
            default => DonationStatus::Pending,
        };

        if ($donation->status === DonationStatus::Successful) {
            $donation->paid_at = now();
        }

        $donation->save();
    }
}
