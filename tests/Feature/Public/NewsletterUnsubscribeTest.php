<?php

namespace Tests\Feature\Public;

use App\Models\NewsletterSubscriber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NewsletterUnsubscribeTest extends TestCase
{
    use RefreshDatabase;

    public function test_se_desabonner_avec_un_token_valide_renseigne_unsubscribed_at(): void
    {
        $abonne = NewsletterSubscriber::factory()->create(['token' => 'jeton-actif']);

        $this->get('/newsletter/desabonnement/jeton-actif')->assertOk();

        $this->assertNotNull($abonne->fresh()->unsubscribed_at);
    }

    public function test_se_desabonner_avec_un_token_inconnu_renvoie_une_404(): void
    {
        $this->get('/newsletter/desabonnement/jeton-inexistant')->assertNotFound();
    }

    public function test_se_reinscrire_apres_desabonnement_regenere_le_token_et_redemande_confirmation(): void
    {
        Mail::fake();
        $ancienToken = 'ancien-jeton';
        $abonne = NewsletterSubscriber::factory()->create([
            'email' => 'awa@example.com',
            'token' => $ancienToken,
            'confirmed_at' => now(),
            'unsubscribed_at' => now(),
        ]);

        $this->post('/newsletter', ['email' => 'awa@example.com']);

        $abonne->refresh();
        $this->assertNull($abonne->unsubscribed_at);
        $this->assertNull($abonne->confirmed_at);
        $this->assertNotSame($ancienToken, $abonne->token);
    }

    public function test_l_ancien_lien_de_desabonnement_devient_invalide_apres_reinscription(): void
    {
        // Le token change au réabonnement, donc l'ancien lien renvoie 404 plutôt que de
        // désabonner silencieusement le nouveau cycle d'inscription.
        $abonne = NewsletterSubscriber::factory()->create([
            'token' => 'ancien-jeton',
            'unsubscribed_at' => now(),
        ]);
        Mail::fake();

        $this->post('/newsletter', ['email' => $abonne->email]);

        $this->get('/newsletter/desabonnement/ancien-jeton')->assertNotFound();
    }
}
