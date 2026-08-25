<?php

namespace Tests\Feature\Public;

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrivacyPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_page_de_confidentialite_affiche_le_contenu(): void
    {
        Page::create([
            'slug' => 'confidentialite',
            'title' => 'Politique de confidentialité',
            'body' => '<p>Contenu unique de test sur la confidentialité.</p>',
        ]);

        $response = $this->get('/confidentialite');

        $response->assertOk()
            ->assertSee('Politique de confidentialité')
            ->assertSee('Contenu unique de test sur la confidentialité.', false);
    }

    public function test_le_lien_vers_la_page_de_confidentialite_est_present_dans_le_pied_de_page(): void
    {
        $this->get('/')->assertSee(route('privacy'), false);
    }
}
