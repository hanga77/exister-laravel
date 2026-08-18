<?php

namespace Tests\Feature\Public;

use App\Mail\NewsletterConfirmation;
use App\Models\NewsletterSubscriber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NewsletterSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_une_inscription_valide_cree_l_abonne_et_envoie_l_email_de_confirmation(): void
    {
        Mail::fake();

        $this->post('/newsletter', ['email' => 'awa@example.com'])
            ->assertRedirect();

        $this->assertDatabaseHas('newsletter_subscribers', [
            'email' => 'awa@example.com',
            'confirmed_at' => null,
        ]);

        Mail::assertSent(NewsletterConfirmation::class, fn (NewsletterConfirmation $mail) => $mail->hasTo('awa@example.com'));

        $abonne = NewsletterSubscriber::where('email', 'awa@example.com')->firstOrFail();
        $this->assertStringContainsString('Confirmez votre inscription', (new NewsletterConfirmation($abonne))->render());
    }

    public function test_l_inscription_echoue_avec_un_email_invalide(): void
    {
        $this->post('/newsletter', ['email' => 'pas-un-email'])
            ->assertSessionHasErrors('email', null, 'newsletter');
    }

    public function test_un_abonne_deja_actif_ne_recoit_pas_un_second_email(): void
    {
        Mail::fake();
        NewsletterSubscriber::factory()->create(['email' => 'awa@example.com', 'unsubscribed_at' => null]);

        $this->post('/newsletter', ['email' => 'awa@example.com']);

        Mail::assertNothingSent();
        $this->assertDatabaseCount('newsletter_subscribers', 1);
    }

    public function test_confirmer_avec_un_token_valide_renseigne_confirmed_at(): void
    {
        $abonne = NewsletterSubscriber::factory()->create(['token' => 'jeton-valide', 'confirmed_at' => null]);

        $this->get('/newsletter/confirmer/jeton-valide')->assertOk();

        $this->assertNotNull($abonne->fresh()->confirmed_at);
    }

    public function test_confirmer_avec_un_token_inconnu_renvoie_une_404(): void
    {
        $this->get('/newsletter/confirmer/jeton-inexistant')->assertNotFound();
    }
}
