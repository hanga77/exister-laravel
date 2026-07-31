<?php

namespace App\Actions;

use App\Enums\DonationStatus;
use App\Mail\DonationReceived;
use App\Models\Donation;
use Illuminate\Support\Facades\Mail;

class ConfirmDonation
{
    public function handle(Donation $donation, string $providerStatus): void
    {
        if ($donation->status === DonationStatus::Successful) {
            // Déjà confirmé : ne rien refaire (idempotence webhook/filet de sécurité).
            return;
        }

        $newStatus = match ($providerStatus) {
            'SUCCESSFUL' => DonationStatus::Successful,
            'FAILED' => DonationStatus::Failed,
            default => DonationStatus::Pending,
        };

        $donation->status = $newStatus;

        if ($newStatus === DonationStatus::Successful) {
            $donation->paid_at = now();
        }

        $donation->save();

        if ($newStatus === DonationStatus::Successful && $donation->donor_email) {
            Mail::to($donation->donor_email)->send(new DonationReceived($donation));
        }
    }
}
