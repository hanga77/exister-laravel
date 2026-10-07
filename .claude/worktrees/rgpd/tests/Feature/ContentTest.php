<?php

namespace Tests\Feature;

use App\Enums\PostType;
use App\Models\Event;
use App\Models\Partner;
use App\Models\Post;
use App\Models\Testimonial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_scope_published_exclut_brouillons_et_publications_futures(): void
    {
        Post::factory()->create(['published_at' => now()->subDay()]);
        Post::factory()->create(['published_at' => null]);
        Post::factory()->create(['published_at' => now()->addDay()]);

        $this->assertSame(1, Post::published()->count());
    }

    public function test_une_annonce_est_un_type_de_post(): void
    {
        $annonce = Post::factory()->announcement()->create();

        $this->assertSame(PostType::Announcement, $annonce->type);
    }

    public function test_le_statut_d_un_evenement_depend_des_dates(): void
    {
        $aVenir = Event::factory()->create([
            'starts_at' => now()->addWeek(), 'ends_at' => now()->addWeek()->addDay(),
        ]);
        $enCours = Event::factory()->create([
            'starts_at' => now()->subDay(), 'ends_at' => now()->addDay(),
        ]);
        $passe = Event::factory()->create([
            'starts_at' => now()->subWeek(), 'ends_at' => now()->subWeek()->addDay(),
        ]);

        $this->assertSame('upcoming', $aVenir->status);
        $this->assertSame('ongoing', $enCours->status);
        $this->assertSame('past', $passe->status);
    }

    public function test_temoignages_et_partenaires_se_creent(): void
    {
        $this->assertNotNull(Testimonial::factory()->create()->quote);
        $this->assertNotNull(Partner::factory()->create()->name);
    }
}
