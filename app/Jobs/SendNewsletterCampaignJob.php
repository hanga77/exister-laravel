<?php

namespace App\Jobs;

use App\Mail\NewsletterCampaignMail;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSubscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendNewsletterCampaignJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public readonly NewsletterCampaign $campaign)
    {
    }

    public function handle(): void
    {
        $abonnes = NewsletterSubscriber::whereNotNull('confirmed_at')
            ->whereNull('unsubscribed_at')
            ->get();

        $envoyes = 0;

        foreach ($abonnes as $abonne) {
            try {
                Mail::to($abonne->email)->send(new NewsletterCampaignMail($this->campaign, $abonne));
                $envoyes++;
            } catch (Throwable $e) {
                // Un échec d'envoi individuel (email invalide, etc.) ne doit pas interrompre
                // le reste de la campagne — on logue et on continue.
                Log::warning("Échec d'envoi de la campagne newsletter à un abonné", [
                    'campaign_id' => $this->campaign->id,
                    'subscriber_id' => $abonne->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->campaign->update([
            'sent_at' => now(),
            'recipients_count' => $envoyes,
        ]);
    }
}
