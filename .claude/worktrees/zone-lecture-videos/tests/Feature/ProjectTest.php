<?php

namespace Tests\Feature;

use App\Enums\DonationStatus;
use App\Enums\ProjectStatus;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Models\Donation;
use App\Models\Project;
use App\Models\ProjectUpdate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_slug_est_genere_depuis_le_titre(): void
    {
        $projet = Project::factory()->create(['title' => 'Réhabilitation des dortoirs']);

        $this->assertSame('rehabilitation-des-dortoirs', $projet->slug);
    }

    public function test_les_slugs_sont_uniques(): void
    {
        $a = Project::factory()->create(['title' => 'Autonomie en eau']);
        $b = Project::factory()->create(['title' => 'Autonomie en eau']);

        $this->assertNotSame($a->slug, $b->slug);
    }

    public function test_un_projet_a_des_mises_a_jour(): void
    {
        $projet = Project::factory()->create();
        ProjectUpdate::factory()->for($projet)->count(2)->create();

        $this->assertCount(2, $projet->updates);
    }

    public function test_le_scope_published_filtre(): void
    {
        Project::factory()->create(['is_published' => true]);
        Project::factory()->create(['is_published' => false]);

        $this->assertSame(1, Project::published()->count());
    }

    public function test_le_statut_est_un_enum(): void
    {
        $projet = Project::factory()->create(['status' => ProjectStatus::Ongoing]);

        $this->assertSame(ProjectStatus::Ongoing, $projet->fresh()->status);
    }

    public function test_la_table_admin_affiche_l_avancement_du_projet(): void
    {
        $projet = Project::factory()->create(['goal_amount' => 10000, 'currency' => 'XAF']);
        Donation::factory()->for($projet)->create(['amount' => 5000, 'status' => DonationStatus::Successful]);

        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ListProjects::class)
            ->assertSee('50 %')
            ->assertSee('5 000 XAF');
    }
}
