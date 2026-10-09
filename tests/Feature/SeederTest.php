<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Center;
use App\Models\Page;
use App\Models\Project;
use App\Models\Setting;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_seed_est_complet_et_idempotent(): void
    {
        $this->seed();
        $this->seed(); // seconde exécution : aucun doublon

        $this->assertSame(1, User::where('email', 'admin@exister-org.com')->count());
        $this->assertSame(UserRole::Admin, User::where('email', 'admin@exister-org.com')->first()->role);
        $this->assertSame(8, Project::count());
        $this->assertSame(4, Center::count());
        $this->assertNotNull(Page::where('slug', 'accueil')->first());
        $this->assertNotNull(Page::where('slug', 'a-propos')->first());
        $this->assertSame(8, TeamMember::count());
        $this->assertSame('info.exister@gmail.com', Setting::current()->contact_email);
    }

    public function test_le_fondateur_est_seede_comme_responsable(): void
    {
        $this->seed();

        $fondateur = TeamMember::where('name', 'Biloa Ludovic')->first();

        $this->assertNotNull($fondateur);
        $this->assertTrue($fondateur->is_leadership);
    }

    public function test_chaque_projet_seede_est_associe_a_au_moins_un_centre(): void
    {
        $this->seed();

        Project::all()->each(
            fn (Project $projet) => $this->assertGreaterThan(0, $projet->centers()->count())
        );
    }

    public function test_chaque_centre_accompagne_a_un_effectif_de_pensionnaires(): void
    {
        $this->seed();

        // Les deux centres visités (Foyer École, ALFA) n'ont pas encore d'effectif connu.
        Center::whereIn('name', ['Acenamm', 'Le Bon Berger'])->get()->each(
            fn (Center $centre) => $this->assertNotNull($centre->residents_count)
        );
    }

    public function test_les_projets_ne_sont_rattaches_qu_aux_centres_accompagnes(): void
    {
        $this->seed();

        $centresDesProjets = Project::with('centers')->get()->flatMap->centers->pluck('name')->unique()->sort()->values()->all();

        $this->assertSame(['Acenamm', 'Le Bon Berger'], $centresDesProjets);
    }

    public function test_la_galerie_reprend_les_photos_de_l_ancien_site_sans_doublon(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(3, Center::where('name', 'Acenamm')->first()->getMedia('gallery')->count());
        $this->assertSame(10, Center::where('name', 'Le Bon Berger')->first()->getMedia('gallery')->count());
        $this->assertSame(2, Center::where('name', 'like', 'Foyer École%')->first()->getMedia('gallery')->count());
        $this->assertSame(1, Center::where('name', 'like', 'ALFA%')->first()->getMedia('gallery')->count());
    }

    public function test_reseeder_ne_reinitialise_pas_le_mot_de_passe_admin_deja_change(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@exister-org.com')->first();
        $admin->update(['password' => 'MotDePasseChangeParLAdmin!']);

        $this->seed();

        $this->assertTrue(
            Hash::check('MotDePasseChangeParLAdmin!', $admin->fresh()->password)
        );
    }
}
