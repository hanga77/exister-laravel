<?php

namespace Tests\Feature\Public;

use App\Enums\ProjectStatus;
use App\Models\Center;
use App\Models\Project;
use App\Models\ProjectUpdate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectPublicTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_liste_des_projets_affiche_les_projets_publies(): void
    {
        Project::factory()->create(['title' => 'Autonomie en eau', 'is_published' => true]);
        Project::factory()->create(['title' => 'Projet non publié', 'is_published' => false]);

        $response = $this->get('/projets');

        $response->assertOk()
            ->assertSee('Autonomie en eau')
            ->assertDontSee('Projet non publié');
    }

    public function test_la_fiche_projet_affiche_le_detail_les_centres_et_les_mises_a_jour(): void
    {
        $projet = Project::factory()->create([
            'title' => 'Réhabilitation des toilettes',
            'status' => ProjectStatus::Ongoing,
            'is_published' => true,
        ]);
        $centre = Center::factory()->create(['name' => 'Foyer Espérance']);
        $projet->centers()->attach($centre);
        ProjectUpdate::factory()->for($projet)->create(['title' => 'Livraison des matériaux']);

        $this->get('/projets/'.$projet->slug)
            ->assertOk()
            ->assertSee('Réhabilitation des toilettes')
            ->assertSee('Foyer Espérance')
            ->assertSee('Livraison des matériaux');
    }

    public function test_un_projet_non_publie_renvoie_404(): void
    {
        $projet = Project::factory()->create(['is_published' => false]);

        $this->get('/projets/'.$projet->slug)->assertNotFound();
    }
}
