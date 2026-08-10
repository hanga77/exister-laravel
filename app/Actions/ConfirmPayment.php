<?php

namespace App\Actions;

use App\Enums\DonationStatus;
use App\Enums\MembershipStatus;
use App\Enums\ReferralCreditStatus;
use App\Mail\DonationReceived;
use App\Mail\MembershipConfirmed;
use App\Models\Donation;
use App\Models\Membership;
use App\Models\ReferralCredit;
use Illuminate\Support\Facades\Mail;

class ConfirmPayment
{
    public function handle(Donation|Membership $payment, string $providerStatus): void
    {
        if ($payment instanceof Donation) {
            $this->confirmDonation($payment, $providerStatus);

            return;
        }

        $this->confirmMembership($payment, $providerStatus);
    }

    private function confirmDonation(Donation $donation, string $providerStatus): void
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

    private function confirmMembership(Membership $membership, string $providerStatus): void
    {
        if ($membership->status === MembershipStatus::Active) {
            // Déjà confirmée : ne rien refaire (idempotence webhook/filet de sécurité).
            return;
        }

        if ($providerStatus === 'FAILED') {
            // Un échec définitif ne fait rien avancer sur la Membership elle-même (la ligne
            // reste pending, le membre peut retenter le paiement) — mais tout crédit de
            // parrainage consommé pour ce paiement raté doit être restauré disponible, sinon
            // il serait perdu définitivement (aucune resource admin ne permet de le réactiver).
            ReferralCredit::where('membership_id', $membership->id)
                ->where('status', ReferralCreditStatus::Consumed)
                ->update(['status' => ReferralCreditStatus::Available, 'membership_id' => null]);

            return;
        }

        if ($providerStatus !== 'SUCCESSFUL') {
            // Statut intermédiaire (ex. PENDING pendant que le membre confirme sur son
            // téléphone) : on ne touche à rien — ni la Membership, ni les crédits consommés,
            // qui doivent rester réservés tant que le paiement peut encore réussir. Les
            // libérer ici permettrait un double usage du même crédit si le paiement finit
            // par réussir après une revérification intermédiaire (filet de sécurité planifié).
            return;
        }

        $isFirstActiveMembership = ! Membership::where('user_id', $membership->user_id)
            ->whereIn('status', [MembershipStatus::Active, MembershipStatus::Expired])
            ->where('id', '!=', $membership->id)
            ->exists();

        $membership->status = MembershipStatus::Active;
        $membership->save();

        if ($isFirstActiveMembership && $membership->user?->referred_by) {
            ReferralCredit::create([
                'referrer_id' => $membership->user->referred_by,
                'referred_user_id' => $membership->user_id,
                'amount' => 1000,
                'status' => ReferralCreditStatus::Available,
            ]);
        }

        if ($membership->user?->email) {
            Mail::to($membership->user->email)->send(new MembershipConfirmed($membership));
        }
    }
}
