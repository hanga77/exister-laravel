<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Center;
use App\Models\DonorGalleryImage;
use App\Models\Event;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Post;
use App\Models\Project;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MediaTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): string
    {
        return __DIR__.'/../fixtures/test-image.jpg';
    }

    public function test_un_projet_a_une_image_phare_unique(): void
    {
        $projet = Project::factory()->create();

        $projet->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('featured');
        $projet->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('featured');

        $this->assertCount(1, $projet->fresh()->getMedia('featured'));
    }

    public function test_un_projet_peut_avoir_plusieurs_images_secondaires(): void
    {
        $projet = Project::factory()->create();

        $projet->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('gallery');
        $projet->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('gallery');

        $this->assertCount(2, $projet->fresh()->getMedia('gallery'));
    }

    public function test_une_page_a_une_image_de_couverture_unique(): void
    {
        $page = Page::factory()->create();

        $page->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('hero');
        $page->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('hero');

        $this->assertCount(1, $page->fresh()->getMedia('hero'));
    }

    public function test_un_partenaire_a_un_logo_unique(): void
    {
        $partenaire = Partner::factory()->create();

        $partenaire->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('logo');
        $partenaire->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('logo');

        $this->assertCount(1, $partenaire->fresh()->getMedia('logo'));
    }

    public function test_un_temoignage_a_une_photo_unique(): void
    {
        $temoignage = Testimonial::factory()->create();

        $temoignage->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('photo');
        $temoignage->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('photo');

        $this->assertCount(1, $temoignage->fresh()->getMedia('photo'));
    }

    public function test_un_article_a_une_image_mise_en_avant_unique(): void
    {
        $article = Post::factory()->create();

        $article->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('featured');
        $article->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('featured');

        $this->assertCount(1, $article->fresh()->getMedia('featured'));
    }

    public function test_un_article_peut_avoir_plusieurs_photos_supplementaires(): void
    {
        $article = Post::factory()->create();

        $article->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('gallery');
        $article->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('gallery');

        $this->assertCount(2, $article->fresh()->getMedia('gallery'));
    }

    public function test_une_activite_peut_avoir_plusieurs_photos(): void
    {
        $activite = Activity::factory()->create();

        $activite->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('gallery');
        $activite->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('gallery');

        $this->assertCount(2, $activite->fresh()->getMedia('gallery'));
    }

    public function test_un_evenement_a_une_image_mise_en_avant_unique(): void
    {
        $evenement = Event::factory()->create();

        $evenement->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('featured');
        $evenement->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('featured');

        $this->assertCount(1, $evenement->fresh()->getMedia('featured'));
    }

    public function test_un_centre_peut_avoir_plusieurs_photos_de_galerie(): void
    {
        $centre = Center::factory()->create();

        $centre->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('gallery');
        $centre->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('gallery');

        $this->assertCount(2, $centre->fresh()->getMedia('gallery'));
    }

    public function test_un_membre_de_lequipe_a_une_photo_unique(): void
    {
        $membre = TeamMember::factory()->create();

        $membre->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('photo');
        $membre->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('photo');

        $this->assertCount(1, $membre->fresh()->getMedia('photo'));
    }

    public function test_une_photo_de_la_galerie_donateurs_est_unique(): void
    {
        $photo = DonorGalleryImage::factory()->create();

        $photo->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('image');
        $photo->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('image');

        $this->assertCount(1, $photo->fresh()->getMedia('image'));
    }

    public function test_les_pages_admin_centre_equipe_et_galerie_donateurs_repondent(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/admin/centers')->assertOk();
        $this->get('/admin/team-members')->assertOk();
        $this->get('/admin/donor-gallery-images')->assertOk();
    }
}
