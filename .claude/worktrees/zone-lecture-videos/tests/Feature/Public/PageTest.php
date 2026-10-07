<?php

namespace Tests\Feature\Public;

use App\Models\Page;
use App\Models\Setting;
use App\Models\TeamMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_page_a_propos_affiche_le_texte_et_l_equipe(): void
    {
        Page::create([
            'slug' => 'a-propos',
            'title' => 'À propos',
            'body' => '<p>EXISTER a été créé pour soutenir les orphelinats.</p>',
        ]);
        // Noms délibérément inversés par rapport à l'ordre alphabétique et
        // à l'ordre de création : si le contrôleur ne triait que par nom
        // (ou par id), "Amina" apparaîtrait avant "Zowa" et ce test passerait
        // même sans le tri par is_leadership. Le nommer ainsi force le test
        // à réellement vérifier ce tri, pas une coïncidence alphabétique.
        TeamMember::factory()->create(['name' => 'Amina Bénévole', 'role_title' => 'Bénévole', 'is_leadership' => false, 'is_published' => true]);
        TeamMember::factory()->create(['name' => 'Zowa Responsable', 'role_title' => 'Fondateur', 'is_leadership' => true, 'is_published' => true]);

        $response = $this->get('/a-propos');

        $response->assertOk()
            ->assertSee('EXISTER a été créé pour soutenir les orphelinats.', false)
            ->assertSee('Amina Bénévole')
            ->assertSee('Zowa Responsable');

        $responsablePosition = strpos($response->getContent(), 'Zowa Responsable');
        $benevolePosition = strpos($response->getContent(), 'Amina Bénévole');
        $this->assertLessThan($benevolePosition, $responsablePosition, 'les responsables doivent apparaître avant le reste de l\'équipe même si leur nom vient après alphabétiquement');
    }

    public function test_le_formulaire_de_contact_cree_un_message(): void
    {
        $this->get('/contact')->assertOk()->assertSee('Contact');

        $this->post('/contact', [
            'name' => 'Marie Curie',
            'email' => 'marie@example.com',
            'phone' => '+237600000000',
            'subject' => 'Question sur un don',
            'message' => 'Bonjour, je souhaite faire un don.',
        ])->assertRedirect('/contact');

        $this->assertDatabaseHas('contact_messages', [
            'name' => 'Marie Curie',
            'email' => 'marie@example.com',
            'subject' => 'Question sur un don',
        ]);
    }

    public function test_le_formulaire_de_contact_valide_les_champs_requis(): void
    {
        $this->post('/contact', [])->assertSessionHasErrors(['name', 'email', 'message']);
    }

    public function test_les_pages_don_et_benevolat_affichent_les_coordonnees(): void
    {
        Setting::current()->update(['contact_email' => 'don@exister-test.org']);

        $this->get('/faire-un-don')->assertOk()->assertSee('don@exister-test.org');
        $this->get('/devenir-benevole')->assertOk()->assertSee('don@exister-test.org');
    }
}
