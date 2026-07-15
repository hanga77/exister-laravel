<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Partner;
use App\Models\Post;
use App\Models\Testimonial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MediaTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): string
    {
        return __DIR__ . '/../fixtures/test-image.jpg';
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

    public function test_un_evenement_a_une_image_mise_en_avant_unique(): void
    {
        $evenement = Event::factory()->create();

        $evenement->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('featured');
        $evenement->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('featured');

        $this->assertCount(1, $evenement->fresh()->getMedia('featured'));
    }
}
