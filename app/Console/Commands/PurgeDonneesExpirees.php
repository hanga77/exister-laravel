<?php

namespace App\Console\Commands;

use App\Enums\VolunteerStatus;
use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use App\Models\Volunteer;
use Illuminate\Console\Command;

class PurgeDonneesExpirees extends Command
{
    protected $signature = 'rgpd:purge-donnees-expirees';

    protected $description = "Supprime les donnees personnelles sans compte associe au-dela de leur delai de conservation";

    public function handle(): int
    {
        $messagesSupprimes = ContactMessage::whereNotNull('read_at')
            ->where('read_at', '<', now()->subMonths(config('rgpd.retention.contact_messages_months')))
            ->delete();

        $candidaturesSupprimees = Volunteer::where('status', VolunteerStatus::Rejected)
            ->where('updated_at', '<', now()->subMonths(config('rgpd.retention.volunteers_rejected_months')))
            ->delete();

        $abonnementsSupprimes = NewsletterSubscriber::whereNull('confirmed_at')
            ->where('created_at', '<', now()->subDays(config('rgpd.retention.newsletter_unconfirmed_days')))
            ->delete();

        $this->info("Messages de contact supprimes : {$messagesSupprimes}");
        $this->info("Candidatures benevoles supprimees : {$candidaturesSupprimees}");
        $this->info("Inscriptions newsletter supprimees : {$abonnementsSupprimes}");

        return self::SUCCESS;
    }
}
