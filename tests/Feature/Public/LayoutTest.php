<?php

namespace Tests\Feature\Public;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_page_d_accueil_affiche_le_nom_du_site_et_la_navigation(): void
    {
        Setting::current()->update(['site_name' => 'Exister Test']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Exister Test')
            ->assertSee('Projets')
            ->assertSee('Actualités')
            ->assertSee('Événements')
            ->assertSee('Orphelinats')
            ->assertSee('Galerie')
            ->assertSee('À propos')
            ->assertSee('Contact')
            ->assertSee('Faire un don');
    }

    public function test_le_pied_de_page_affiche_les_coordonnees(): void
    {
        Setting::current()->update([
            'contact_email' => 'contact@exister-test.org',
            'contact_phone' => '+237 600 000 000',
        ]);

        $this->get('/')
            ->assertSee('contact@exister-test.org')
            ->assertSee('+237 600 000 000');
    }

    public function test_un_visiteur_voit_les_liens_de_connexion_et_d_inscription(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Connexion')
            ->assertSee("S'inscrire")
            ->assertDontSee('Mon compte');
    }

    public function test_un_membre_connecte_voit_le_lien_mon_compte(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertSee('Mon compte')
            ->assertDontSee('Connexion');
    }
}
