<?php

namespace Tests\Feature\Public;

use App\Enums\DonationStatus;
use App\Enums\PostType;
use App\Enums\ProjectStatus;
use App\Models\Donation;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Post;
use App\Models\Project;
use App\Models\TeamMember;
use App\Models\Testimonial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_l_accueil_affiche_les_projets_en_cours_les_plus_recents(): void
    {
        Page::create(['slug' => 'a-propos', 'title' => 'À propos', 'body' => '<p>Notre mission est de soutenir les orphelinats.</p><p>Deuxième paragraphe.</p>']);

        $projet = Project::factory()->create([
            'title' => 'Réhabilitation des dortoirs',
            'status' => ProjectStatus::Ongoing,
            'goal_amount' => 10000,
            'is_published' => true,
        ]);
        Donation::factory()->for($projet)->create(['amount' => 4000, 'status' => DonationStatus::Successful]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Réhabilitation des dortoirs')
            ->assertSee('Notre mission est de soutenir les orphelinats.', false);
    }

    public function test_l_accueil_affiche_les_dernieres_actualites_publiees(): void
    {
        Page::create(['slug' => 'a-propos', 'title' => 'À propos', 'body' => '<p>Mission.</p>']);
        Post::factory()->create([
            'title' => 'Distribution de vivres à Yaoundé',
            'type' => PostType::News,
            'published_at' => now()->subDay(),
        ]);

        $this->get('/')->assertSee('Distribution de vivres à Yaoundé');
    }

    public function test_l_accueil_affiche_temoignages_partenaires_et_responsables(): void
    {
        Page::create(['slug' => 'a-propos', 'title' => 'À propos', 'body' => '<p>Mission.</p>']);
        Testimonial::factory()->create(['author_name' => 'Jeanne Bénéficiaire', 'is_published' => true]);
        Partner::factory()->create(['name' => 'Fondation Partenaire', 'is_published' => true]);
        TeamMember::factory()->create(['name' => 'Biloa Ludovic', 'is_leadership' => true, 'is_published' => true]);

        $this->get('/')
            ->assertSee('Jeanne Bénéficiaire')
            ->assertSee('Fondation Partenaire')
            ->assertSee('Biloa Ludovic');
    }
}
