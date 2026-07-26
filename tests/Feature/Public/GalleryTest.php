<?php

namespace Tests\Feature\Public;

use App\Models\Center;
use App\Models\DonorGalleryImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GalleryTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): string
    {
        return __DIR__.'/../../fixtures/test-image.jpg';
    }

    public function test_la_galerie_liste_les_filtres_disponibles(): void
    {
        Center::factory()->create(['name' => 'Foyer Espérance']);

        $this->get('/galerie')
            ->assertOk()
            ->assertSee('Foyer Espérance')
            ->assertSee('Galerie des donateurs');
    }

    public function test_le_filtre_centre_affiche_ses_photos(): void
    {
        $centre = Center::factory()->create(['name' => 'Foyer Espérance']);
        $centre->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('gallery');

        $response = $this->get('/galerie?filtre='.$centre->slug);

        $response->assertOk()->assertSee('Foyer Espérance');
        $this->assertStringContainsString($centre->getFirstMediaUrl('gallery'), $response->getContent());
    }

    public function test_le_filtre_donateurs_affiche_la_galerie_donateurs(): void
    {
        $photo = DonorGalleryImage::factory()->create(['caption' => 'Merci à nos donateurs', 'is_published' => true]);
        $photo->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('image');

        $this->get('/galerie?filtre=donateurs')
            ->assertOk()
            ->assertSee('Merci à nos donateurs');
    }

    public function test_le_filtre_donateurs_n_affiche_pas_les_photos_non_publiees(): void
    {
        $photo = DonorGalleryImage::factory()->create(['caption' => 'Brouillon non publié', 'is_published' => false]);
        $photo->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('image');

        $this->get('/galerie?filtre=donateurs')
            ->assertOk()
            ->assertDontSee('Brouillon non publié');
    }
}
