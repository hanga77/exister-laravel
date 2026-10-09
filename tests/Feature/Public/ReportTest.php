<?php

namespace Tests\Feature\Public;

use App\Filament\Resources\Reports\Pages\CreateReport;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileUnacceptableForCollection;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private function pdf(string $nom = 'rapport.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nom, "%PDF-1.4\n1 0 obj << >> endobj\ntrailer << >>\n%%EOF\n");
    }

    private function rapportAvecPdf(array $attributs = []): Report
    {
        $rapport = Report::factory()->create($attributs);
        $rapport->addMedia($this->pdf())->toMediaCollection('document');

        return $rapport;
    }

    public function test_la_page_des_rapports_liste_les_rapports_publies_vers_leur_page_de_lecture(): void
    {
        $rapport = $this->rapportAvecPdf(['title' => 'Rapport financier 2024', 'is_published' => true]);

        $this->get('/rapports')
            ->assertOk()
            ->assertSee('Rapport financier 2024')
            ->assertSee(route('reports.show', $rapport), false)
            ->assertDontSee($rapport->getFirstMediaUrl('document'), false);
    }

    public function test_la_page_d_un_rapport_affiche_la_liseuse_sans_lien_de_telechargement(): void
    {
        $rapport = $this->rapportAvecPdf(['title' => 'Rapport financier 2024', 'is_published' => true]);

        $this->get(route('reports.show', $rapport))
            ->assertOk()
            ->assertSee('Rapport financier 2024')
            ->assertSee('data-pdf-viewer', false)
            ->assertSee('data-src="'.$rapport->getFirstMediaUrl('document').'"', false)
            ->assertDontSee('download', false);
    }

    public function test_un_rapport_non_publie_n_est_ni_liste_ni_lisible(): void
    {
        $rapport = $this->rapportAvecPdf(['title' => 'Brouillon confidentiel', 'is_published' => false]);

        $this->get('/rapports')->assertOk()->assertDontSee('Brouillon confidentiel');
        $this->get(route('reports.show', $rapport))->assertNotFound();
    }

    public function test_un_rapport_publie_sans_fichier_n_est_ni_liste_ni_lisible(): void
    {
        $rapport = Report::factory()->create(['title' => 'Rapport sans fichier', 'is_published' => true]);

        $this->get('/rapports')->assertOk()->assertDontSee('Rapport sans fichier');
        $this->get(route('reports.show', $rapport))->assertNotFound();
    }

    public function test_la_page_des_rapports_renvoie_vers_le_rapport_d_activites_detaille(): void
    {
        $this->get('/rapports')->assertSee(route('activity-report'), false);
    }

    public function test_les_rapports_sont_dans_le_pied_de_page_et_le_sitemap(): void
    {
        $rapport = $this->rapportAvecPdf(['is_published' => true]);

        $this->get('/')->assertSee(route('reports.index'), false);
        $this->get('/sitemap.xml')
            ->assertSee('<loc>'.route('reports.index').'</loc>', false)
            ->assertSee('<loc>'.route('reports.show', $rapport).'</loc>', false);
    }

    public function test_la_collection_document_n_accepte_que_les_pdf(): void
    {
        $rapport = Report::factory()->create();
        $rapport->addMedia($this->pdf())->toMediaCollection('document');
        $this->assertTrue($rapport->fresh()->hasMedia('document'));

        $this->expectException(FileUnacceptableForCollection::class);
        $rapport->addMedia(UploadedFile::fake()->create('presentation.pptx', 50))->toMediaCollection('document');
    }

    public function test_un_faux_pdf_est_refuse(): void
    {
        $this->expectException(FileUnacceptableForCollection::class);

        Report::factory()->create()
            ->addMedia(UploadedFile::fake()->createWithContent('page.pdf', '<html><script>alert(1)</script></html>'))
            ->toMediaCollection('document');
    }

    public function test_la_page_admin_des_rapports_repond(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/admin/reports')->assertOk();
        $this->get('/admin/reports/create')->assertOk();
    }

    public function test_l_admin_depose_un_pdf_depuis_le_panel(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateReport::class)
            ->fillForm([
                'title' => 'Présentation partenaires',
                'document' => [$this->pdf('presentation.pdf')],
                'is_published' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $rapport = Report::where('title', 'Présentation partenaires')->firstOrFail();
        $this->assertSame('presentation-partenaires', $rapport->slug);
        $this->assertSame('presentation.pdf', $rapport->getFirstMedia('document')->file_name);
    }

    public function test_le_panel_refuse_un_powerpoint(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateReport::class)
            ->fillForm([
                'title' => 'Présentation',
                'document' => [UploadedFile::fake()->create('presentation.pptx', 50)],
            ])
            ->call('create')
            ->assertHasFormErrors(['document']);

        $this->assertDatabaseMissing('reports', ['title' => 'Présentation']);
    }
}
