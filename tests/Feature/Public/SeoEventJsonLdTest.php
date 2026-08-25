<?php

namespace Tests\Feature\Public;

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoEventJsonLdTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_fiche_evenement_contient_le_json_ld_event(): void
    {
        $evenement = Event::factory()->create([
            'title' => 'Journée portes ouvertes',
            'location' => 'Yaoundé, Bastos',
            'starts_at' => '2026-09-15 09:00:00',
            'ends_at' => '2026-09-15 17:00:00',
        ]);

        $response = $this->get('/evenements/'.$evenement->slug);

        $response->assertOk();
        $response->assertSee('"@type":"Event"', false);
        $response->assertSee('"name":"Journée portes ouvertes"', false);
        $response->assertSee('"startDate":"'.$evenement->starts_at->toIso8601String(), false);
        $response->assertSee('"endDate":"'.$evenement->ends_at->toIso8601String(), false);
        $response->assertSee('"@type":"Place"', false);
        $response->assertSee('"name":"Yaoundé, Bastos"', false);
    }

    public function test_la_liste_des_evenements_ne_contient_pas_de_json_ld_event(): void
    {
        Event::factory()->create();

        $this->get('/evenements')
            ->assertOk()
            ->assertDontSee('"@type":"Event"', false);
    }
}
