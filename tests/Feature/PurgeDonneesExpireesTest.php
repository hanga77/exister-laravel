<?php

namespace Tests\Feature;

use App\Enums\VolunteerStatus;
use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use App\Models\Volunteer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurgeDonneesExpireesTest extends TestCase
{
    use RefreshDatabase;

    public function test_purge_les_messages_de_contact_traites_depuis_plus_de_12_mois(): void
    {
        $ancien = ContactMessage::factory()->create(['read_at' => now()->subMonths(13)]);
        $recent = ContactMessage::factory()->create(['read_at' => now()->subMonths(2)]);
        $nonLu = ContactMessage::factory()->create(['read_at' => null]);

        $this->artisan('rgpd:purge-donnees-expirees');

        $this->assertNull(ContactMessage::find($ancien->id));
        $this->assertNotNull(ContactMessage::find($recent->id));
        $this->assertNotNull(ContactMessage::find($nonLu->id));
    }

    public function test_purge_les_candidatures_benevoles_rejetees_depuis_plus_de_24_mois(): void
    {
        $ancienneRejetee = Volunteer::factory()->create(['status' => VolunteerStatus::Rejected, 'updated_at' => now()->subMonths(25)]);
        $recenteRejetee = Volunteer::factory()->create(['status' => VolunteerStatus::Rejected, 'updated_at' => now()->subMonths(2)]);
        $ancienneApprouvee = Volunteer::factory()->create(['status' => VolunteerStatus::Approved, 'updated_at' => now()->subMonths(25)]);

        $this->artisan('rgpd:purge-donnees-expirees');

        $this->assertNull(Volunteer::find($ancienneRejetee->id));
        $this->assertNotNull(Volunteer::find($recenteRejetee->id));
        $this->assertNotNull(Volunteer::find($ancienneApprouvee->id));
    }

    public function test_purge_les_inscriptions_newsletter_non_confirmees_depuis_plus_de_30_jours(): void
    {
        $ancienneNonConfirmee = NewsletterSubscriber::factory()->create(['confirmed_at' => null, 'created_at' => now()->subDays(31)]);
        $recenteNonConfirmee = NewsletterSubscriber::factory()->create(['confirmed_at' => null, 'created_at' => now()->subDays(5)]);
        $confirmee = NewsletterSubscriber::factory()->create(['confirmed_at' => now()->subDays(31), 'created_at' => now()->subDays(31)]);

        $this->artisan('rgpd:purge-donnees-expirees');

        $this->assertNull(NewsletterSubscriber::find($ancienneNonConfirmee->id));
        $this->assertNotNull(NewsletterSubscriber::find($recenteNonConfirmee->id));
        $this->assertNotNull(NewsletterSubscriber::find($confirmee->id));
    }
}
