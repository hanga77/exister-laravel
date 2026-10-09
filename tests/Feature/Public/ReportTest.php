<?php

namespace Tests\Feature\Public;

use App\Filament\Resources\Reports\Pages\CreateReport;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private function rapportAvecDocument(array $attributs = [], string $fichier = 'rapport.pdf'): Report
    {
        $rapport = Report::factory()->create($attributs);
        $rapport->addMedia(UploadedFile::fake()->create($fichier, 200, 'application/pdf'))
            ->toMediaCollection('document');

        return $rapport;
    }

    public function test_la_page_des_rapports_liste_les_rapports_publies_avec_leur_lien_de_telechargement(): void
    {
        $rapport = $this->rapportAvecDocument(['title' => 'Rapport financier 2024', 'is_published' => true]);

        $this->get('/rapports')
            ->assertOk()
            ->assertSee('Rapport financier 2024')
            ->assertSee($rapport->getFirstMediaUrl('document'), false)
            ->assertSee('PDF');
    }

    public function test_un_rapport_non_publie_n_apparait_pas(): void
    {
        $this->rapportAvecDocument(['title' => 'Brouillon confidentiel', 'is_published' => false]);

        $this->get('/rapports')->assertOk()->assertDontSee('Brouillon confidentiel');
    }

    public function test_un_rapport_publie_sans_fichier_n_apparait_pas(): void
    {
        Report::factory()->create(['title' => 'Rapport sans fichier', 'is_published' => true]);

        $this->get('/rapports')->assertOk()->assertDontSee('Rapport sans fichier');
    }

    public function test_la_page_des_rapports_renvoie_vers_le_rapport_d_activites_detaille(): void
    {
        $this->get('/rapports')->assertSee(route('activity-report'), false);
    }

    public function test_le_lien_vers_les_rapports_est_dans_le_pied_de_page_et_le_sitemap(): void
    {
        $this->get('/')->assertSee(route('reports.index'), false);
        $this->get('/sitemap.xml')->assertSee('<loc>'.route('reports.index').'</loc>', false);
    }

    public function test_la_collection_document_accepte_les_documents_bureautiques_mais_refuse_une_page_html(): void
    {
        $rapport = Report::factory()->create();

        foreach (['rapport.docx', 'presentation.pptx', 'budget.xlsx'] as $fichier) {
            $rapport->addMedia(UploadedFile::fake()->create($fichier, 50))->toMediaCollection('document');
            $this->assertSame($fichier, $rapport->fresh()->getFirstMedia('document')->file_name);
        }

        $this->expectException(\Spatie\MediaLibrary\MediaCollections\Exceptions\FileUnacceptableForCollection::class);
        $rapport->addMedia(UploadedFile::fake()->create('page.html', 1))->toMediaCollection('document');
    }

    public function test_la_page_admin_des_rapports_repond(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/admin/reports')->assertOk();
        $this->get('/admin/reports/create')->assertOk();
    }

    public function test_l_admin_depose_un_powerpoint_depuis_le_panel(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateReport::class)
            ->fillForm([
                'title' => 'Présentation partenaires',
                'document' => [UploadedFile::fake()->create('presentation.pptx', 300)],
                'is_published' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $rapport = Report::where('title', 'Présentation partenaires')->firstOrFail();
        $this->assertSame('presentation.pptx', $rapport->getFirstMedia('document')->file_name);
    }

    public function test_le_panel_refuse_un_fichier_html(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateReport::class)
            ->fillForm([
                'title' => 'Piège',
                'document' => [UploadedFile::fake()->create('page.html', 1)],
            ])
            ->call('create')
            ->assertHasFormErrors(['document']);

        $this->assertDatabaseMissing('reports', ['title' => 'Piège']);
    }
}
