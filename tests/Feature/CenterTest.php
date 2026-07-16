<?php

namespace Tests\Feature;

use App\Enums\ActivityStatus;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Models\Activity;
use App\Models\Center;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CenterTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_centre_a_un_nombre_de_residents(): void
    {
        $centre = Center::factory()->create(['residents_count' => 42]);

        $this->assertSame(42, $centre->fresh()->residents_count);
    }

    public function test_le_slug_du_centre_est_genere_depuis_le_nom(): void
    {
        $centre = Center::factory()->create(['name' => 'Foyer Espérance']);

        $this->assertSame('foyer-esperance', $centre->slug);
    }

    public function test_un_centre_peut_etre_associe_a_plusieurs_projets(): void
    {
        $centre = Center::factory()->create();
        $projetA = Project::factory()->create();
        $projetB = Project::factory()->create();

        $centre->projects()->attach([$projetA->id, $projetB->id]);

        $this->assertCount(2, $centre->fresh()->projects);
    }

    public function test_un_projet_peut_etre_associe_a_plusieurs_centres(): void
    {
        $projet = Project::factory()->create();
        $centreA = Center::factory()->create();
        $centreB = Center::factory()->create();

        $projet->centers()->attach([$centreA->id, $centreB->id]);

        $this->assertCount(2, $projet->fresh()->centers);
    }

    public function test_un_centre_a_des_activites(): void
    {
        $centre = Center::factory()->create();
        Activity::factory()->for($centre)->count(2)->create();

        $this->assertCount(2, $centre->fresh()->activities);
    }

    public function test_une_activite_a_un_statut_menee_ou_a_mener(): void
    {
        $activite = Activity::factory()->create(['status' => ActivityStatus::Completed]);

        $this->assertSame(ActivityStatus::Completed, $activite->fresh()->status);
        $this->assertSame('Menée', $activite->status->label());
    }

    public function test_le_formulaire_admin_exige_au_moins_un_centre_pour_un_projet(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateProject::class)
            ->fillForm([
                'title' => 'Projet sans centre',
                'status' => 'upcoming',
                'centers' => [],
            ])
            ->call('create')
            ->assertHasFormErrors(['centers' => 'required']);
    }
}
