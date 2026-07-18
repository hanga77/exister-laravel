<?php

namespace Tests\Feature\Public;

use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\Center;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CenterPublicTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_liste_des_orphelinats_affiche_nom_ville_et_effectif(): void
    {
        Center::factory()->create(['name' => 'Foyer Espérance', 'city' => 'Yaoundé', 'residents_count' => 35]);

        $this->get('/orphelinats')
            ->assertOk()
            ->assertSee('Foyer Espérance')
            ->assertSee('Yaoundé')
            ->assertSee('35');
    }

    public function test_la_fiche_centre_affiche_projets_et_activites(): void
    {
        $centre = Center::factory()->create(['name' => 'Orphelinat Saint-Vincent']);
        $projet = Project::factory()->create(['title' => 'Autonomie en électricité']);
        $centre->projects()->attach($projet);
        Activity::factory()->for($centre)->create(['title' => 'Distribution de vivres', 'status' => ActivityStatus::Completed]);
        Activity::factory()->for($centre)->create(['title' => 'Rénovation prévue', 'status' => ActivityStatus::Planned]);

        $this->get('/orphelinats/'.$centre->slug)
            ->assertOk()
            ->assertSee('Orphelinat Saint-Vincent')
            ->assertSee('Autonomie en électricité')
            ->assertSee('Distribution de vivres')
            ->assertSee('Rénovation prévue');
    }

    public function test_la_fiche_centre_affiche_le_nom_du_responsable(): void
    {
        $centre = Center::factory()->create(['manager_name' => 'Foko Paul']);

        $this->get('/orphelinats/'.$centre->slug)
            ->assertOk()
            ->assertSee('Foko Paul')
            ->assertSee('Responsable du centre');
    }

    public function test_la_fiche_centre_a_un_lien_de_retour_vers_la_liste(): void
    {
        $centre = Center::factory()->create();

        $this->get('/orphelinats/'.$centre->slug)
            ->assertOk()
            ->assertSee(route('centers.index'), false);
    }
}
