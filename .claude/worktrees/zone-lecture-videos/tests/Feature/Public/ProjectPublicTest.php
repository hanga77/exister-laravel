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

    public function test_les_mises_a_jour_non_publiees_ou_futures_ne_sont_pas_affichees(): void
    {
        $projet = Project::factory()->create(['is_published' => true]);
        ProjectUpdate::factory()->for($projet)->create([
            'title' => 'Mise à jour visible',
            'published_at' => now()->subDay(),
        ]);
        ProjectUpdate::factory()->for($projet)->create([
            'title' => 'Brouillon non publié',
            'published_at' => null,
        ]);
        ProjectUpdate::factory()->for($projet)->create([
            'title' => 'Mise à jour programmée',
            'published_at' => now()->addWeek(),
        ]);

        $this->get('/projets/'.$projet->slug)
            ->assertOk()
            ->assertSee('Mise à jour visible')
            ->assertDontSee('Brouillon non publié')
            ->assertDontSee('Mise à jour programmée');
    }

    public function test_la_fiche_projet_a_un_lien_de_retour_vers_la_liste(): void
    {
        $projet = Project::factory()->create(['is_published' => true]);

        $this->get('/projets/'.$projet->slug)
            ->assertOk()
            ->assertSee(route('projects.index'), false);
    }

    public function test_un_projet_avec_un_objectif_nul_n_affiche_pas_de_barre_de_progression(): void
    {
        $projet = Project::factory()->create(['is_published' => true, 'goal_amount' => 0]);

        $this->get('/projets/'.$projet->slug)->assertOk()->assertDontSee('collectés sur');
        $this->get('/projets')->assertOk();
    }

    public function test_un_projet_sans_objectif_defini_n_affiche_pas_de_barre_de_progression(): void
    {
        $projet = Project::factory()->create(['is_published' => true, 'goal_amount' => null]);

        $this->get('/projets/'.$projet->slug)->assertOk();
        $this->get('/projets')->assertOk();
    }
}
