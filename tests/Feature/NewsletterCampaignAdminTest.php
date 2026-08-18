<?php

namespace Tests\Feature;

use App\Filament\Resources\NewsletterCampaigns\Pages\EditNewsletterCampaign;
use App\Models\NewsletterCampaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NewsletterCampaignAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_la_page_liste_des_campagnes_repond(): void
    {
        $this->get('/admin/newsletter-campaigns')->assertOk();
    }

    public function test_une_campagne_brouillon_peut_etre_modifiee(): void
    {
        $campagne = NewsletterCampaign::factory()->create(['subject' => 'Ancien objet']);

        Livewire::test(EditNewsletterCampaign::class, ['record' => $campagne->getRouteKey()])
            ->fillForm(['subject' => 'Nouvel objet'])
            ->call('save');

        $this->assertSame('Nouvel objet', $campagne->fresh()->subject);
    }

    public function test_une_campagne_deja_envoyee_ne_peut_plus_etre_modifiee(): void
    {
        $campagne = NewsletterCampaign::factory()->create([
            'subject' => 'Objet envoyé',
            'sent_at' => now(),
        ]);

        Livewire::test(EditNewsletterCampaign::class, ['record' => $campagne->getRouteKey()])
            ->fillForm(['subject' => 'Tentative de modification'])
            ->call('save');

        $this->assertSame('Objet envoyé', $campagne->fresh()->subject);
    }

    public function test_un_editeur_ne_peut_pas_gerer_les_campagnes_newsletter(): void
    {
        $this->actingAs(User::factory()->editor()->create());

        $this->get('/admin/newsletter-campaigns')->assertForbidden();
    }

    public function test_un_admin_peut_gerer_les_campagnes_newsletter(): void
    {
        $this->get('/admin/newsletter-campaigns')->assertOk();
    }
}
