<?php

namespace Tests\Feature\Public;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityReportPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_page_du_rapport_d_activites_affiche_le_contenu(): void
    {
        $this->get('/rapport-activites')
            ->assertOk()
            ->assertSee("Rapport d'activités 2022–2025")
            ->assertSee('Foyer École des Enfants Aveugles')
            ->assertSee('143 538 080')
            ->assertSee('2 654 230');
    }

    public function test_le_rapport_figure_dans_le_sitemap(): void
    {
        $this->get('/sitemap.xml')->assertSee('<loc>'.route('activity-report').'</loc>', false);
    }
}
