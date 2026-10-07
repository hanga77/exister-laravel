<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_admin_accede_au_panel(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/admin')->assertOk();
    }

    public function test_un_editeur_accede_au_panel(): void
    {
        $this->actingAs(User::factory()->editor()->create());

        $this->get('/admin')->assertOk();
    }

    public function test_un_simple_membre_est_refuse(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin')->assertForbidden();
    }

    public function test_un_visiteur_est_redirige_vers_la_connexion(): void
    {
        $this->get('/admin')->assertRedirect();
    }

    public function test_un_editeur_ne_peut_pas_gerer_les_utilisateurs(): void
    {
        $this->actingAs(User::factory()->editor()->create());

        $this->get('/admin/users')->assertForbidden();
    }

    public function test_un_admin_peut_gerer_les_utilisateurs(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/admin/users')->assertOk();
    }

    public function test_le_tableau_de_bord_affiche_le_nom_et_les_statistiques_exister(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Exister')
            ->assertSee('Fonds collectés')
            ->assertSee('Orphelinats accompagnés');
    }
}
