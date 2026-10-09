<?php

namespace Tests\Feature;

use App\Filament\Resources\Reports\Pages\CreateReport;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PanelUploadDiskTest extends TestCase
{
    use RefreshDatabase;

    private function pdf(string $nom = 'rapport 2022-2025.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nom, "%PDF-1.4\n%%EOF\n");
    }

    public function test_un_fichier_envoye_depuis_le_panel_va_sur_le_disque_public(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateReport::class)
            ->fillForm(['title' => 'Rapport', 'is_published' => true, 'document' => [$this->pdf()]])
            ->call('create')
            ->assertHasNoFormErrors();

        $media = Report::first()->getFirstMedia('document');

        $this->assertSame('public', $media->disk);
        Storage::disk('public')->assertExists($media->getPathRelativeToRoot());
    }

    public function test_la_commande_deplace_les_fichiers_restes_sur_le_disque_prive(): void
    {
        Storage::fake('local');
        $rapport = Report::factory()->create();
        $media = $rapport->addMedia($this->pdf())->toMediaCollection('document', 'local');
        $chemin = $media->getPathRelativeToRoot();
        Storage::disk('local')->assertExists($chemin);

        $this->artisan('media:rendre-publics')->expectsOutputToContain('1 fichier(s) déplacé(s)')->assertSuccessful();

        $media->refresh();
        $this->assertSame('public', $media->disk);
        Storage::disk('public')->assertExists($chemin);
        Storage::disk('local')->assertMissing($chemin);

        $this->artisan('media:rendre-publics')->expectsOutputToContain('0 fichier(s) déplacé(s)')->assertSuccessful();
    }

    public function test_la_commande_ne_rend_pas_public_un_fichier_d_une_collection_non_prevue(): void
    {
        Storage::fake('local');
        $rapport = Report::factory()->create();
        $media = $rapport->addMedia($this->pdf())->toMediaCollection('document', 'local');
        $media->update(['collection_name' => 'piece-justificative']);

        $this->artisan('media:rendre-publics')->expectsOutputToContain('0 fichier(s) déplacé(s)')->assertSuccessful();

        $this->assertSame('local', $media->fresh()->disk);
    }
}
