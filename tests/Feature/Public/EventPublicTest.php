<?php

namespace Tests\Feature\Public;

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventPublicTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_liste_des_evenements_regroupe_par_statut(): void
    {
        Event::factory()->create([
            'title' => 'Collecte à venir',
            'starts_at' => now()->addWeek(),
            'ends_at' => now()->addWeek()->addHours(3),
        ]);
        Event::factory()->create([
            'title' => 'Collecte passée',
            'starts_at' => now()->subWeeks(2),
            'ends_at' => now()->subWeeks(2)->addHours(3),
        ]);

        $this->get('/evenements')
            ->assertOk()
            ->assertSee('Collecte à venir')
            ->assertSee('Collecte passée')
            ->assertSee('À venir')
            ->assertSee('Passés');
    }

    public function test_la_fiche_evenement_affiche_le_detail(): void
    {
        $evenement = Event::factory()->create([
            'title' => 'Journée portes ouvertes',
            'description' => 'Venez découvrir nos actions.',
            'location' => 'Yaoundé',
        ]);

        $this->get('/evenements/'.$evenement->slug)
            ->assertOk()
            ->assertSee('Journée portes ouvertes')
            ->assertSee('Yaoundé');
    }

    public function test_la_fiche_evenement_a_un_lien_de_retour_vers_la_liste(): void
    {
        $evenement = Event::factory()->create();

        $this->get('/evenements/'.$evenement->slug)
            ->assertOk()
            ->assertSee(route('events.index'), false);
    }
}
