<?php

namespace App\Console\Commands;

use App\Enums\DonationChannel;
use App\Enums\DonationPledgeStatus;
use App\Enums\DonationStatus;
use App\Mail\DonationReminder;
use App\Models\Donation;
use App\Models\DonationPledge;
use App\Services\Payments\CamPayGateway;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class SendCamPayReminderEmails extends Command
{
    protected $signature = 'donations:send-campay-reminders';

    protected $description = 'Envoie un rappel de paiement mensuel pour chaque engagement de don CamPay actif arrivé à échéance.';

    public function handle(CamPayGateway $campay): int
    {
        $pledges = DonationPledge::query()
            ->where('channel', DonationChannel::MobileMoney)
            ->where('status', DonationPledgeStatus::Active)
            ->whereNotNull('next_reminder_at')
            ->where('next_reminder_at', '<=', now())
            ->get();

        foreach ($pledges as $pledge) {
            try {
                $reference = 'EXI-'.strtoupper(Str::random(10));

                [$firstName, $lastName] = $this->splitName($pledge->donor_name ?? 'Donateur Fidele');

                $result = $campay->getPaymentLink([
                    'amount' => (string) $pledge->amount,
                    'currency' => $pledge->currency,
                    'description' => 'Don mensuel Exister',
                    'external_reference' => $reference,
                    'redirect_url' => route('donate.return'),
                    'failure_redirect_url' => route('donate.return'),
                    'from' => $pledge->donor_phone ?? '',
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $pledge->donor_email ?? '',
                    'payment_options' => 'MOMO,OM',
                ]);

                Donation::create([
                    'reference' => $reference,
                    'provider_reference' => $result['reference'],
                    'donor_name' => $pledge->donor_name,
                    'donor_email' => $pledge->donor_email,
                    'donor_phone' => $pledge->donor_phone,
                    'amount' => $pledge->amount,
                    'currency' => $pledge->currency,
                    'channel' => $pledge->channel,
                    'status' => DonationStatus::Pending,
                    'project_id' => $pledge->project_id,
                    'donation_pledge_id' => $pledge->id,
                ]);

                if ($pledge->donor_email) {
                    Mail::to($pledge->donor_email)->send(new DonationReminder($pledge, $result['link']));
                }

                $pledge->update(['next_reminder_at' => $pledge->next_reminder_at->addMonthNoOverflow()]);
            } catch (Throwable $e) {
                // On ne fait pas avancer next_reminder_at : l'engagement reste du
                // et sera retente automatiquement lors de la prochaine execution planifiee.
                Log::warning("Échec de l'envoi du rappel de don mensuel CamPay.", [
                    'donation_pledge_id' => $pledge->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return self::SUCCESS;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function splitName(string $fullName): array
    {
        $parts = explode(' ', trim($fullName), 2);

        return [$parts[0], $parts[1] ?? $parts[0]];
    }
}
