<?php

namespace Tests\Feature;

use App\Filament\Resources\NewsletterCampaigns\Pages\ListNewsletterCampaigns;
use App\Jobs\SendNewsletterCampaignJob;
use App\Mail\NewsletterCampaignMail;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class NewsletterCampaignSendTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_job_n_envoie_qu_aux_abonnes_confirmes_et_actifs(): void
    {
        Mail::fake();
        $campagne = NewsletterCampaign::factory()->create();
        $confirmeActif = NewsletterSubscriber::factory()->create(['confirmed_at' => now(), 'unsubscribed_at' => null]);
        NewsletterSubscriber::factory()->create(['confirmed_at' => null, 'unsubscribed_at' => null]);
        NewsletterSubscriber::factory()->create(['confirmed_at' => now(), 'unsubscribed_at' => now()]);

        (new SendNewsletterCampaignJob($campagne))->handle();

        Mail::assertSent(NewsletterCampaignMail::class, 1);
        Mail::assertSent(NewsletterCampaignMail::class, fn (NewsletterCampaignMail $mail) => $mail->hasTo($confirmeActif->email));
    }

    public function test_le_mail_de_campagne_se_rend_avec_le_contenu_de_la_campagne(): void
    {
        $campagne = NewsletterCampaign::factory()->create(['body' => '<p>Contenu unique de la campagne de test</p>']);
        $abonne = NewsletterSubscriber::factory()->create(['confirmed_at' => now(), 'unsubscribed_at' => null]);

        $rendu = (new NewsletterCampaignMail($campagne, $abonne))->render();

        $this->assertStringContainsString('Contenu unique de la campagne de test', $rendu);
    }

    public function test_le_job_renseigne_sent_at_et_recipients_count(): void
    {
        Mail::fake();
        $campagne = NewsletterCampaign::factory()->create();
        NewsletterSubscriber::factory()->count(3)->create(['confirmed_at' => now(), 'unsubscribed_at' => null]);

        (new SendNewsletterCampaignJob($campagne))->handle();

        $campagne->refresh();
        $this->assertNotNull($campagne->sent_at);
        $this->assertSame(3, $campagne->recipients_count);
    }

    public function test_un_echec_d_envoi_individuel_n_interrompt_pas_le_reste_de_la_campagne(): void
    {
        Mail::shouldReceive('to')->andReturnSelf();
        Mail::shouldReceive('send')->andThrow(new Exception('SMTP erreur'));
        $campagne = NewsletterCampaign::factory()->create();
        NewsletterSubscriber::factory()->count(2)->create(['confirmed_at' => now(), 'unsubscribed_at' => null]);

        (new SendNewsletterCampaignJob($campagne))->handle();

        $campagne->refresh();
        // Si tous les envois echouent, la campagne ne doit pas etre marquee comme
        // envoyee : elle resterait bloquee definitivement sans qu'aucun email n'ait
        // ete livre. Elle reste un brouillon modifiable/renvoyable.
        $this->assertNull($campagne->sent_at);
    }

    public function test_le_job_ne_renvoie_pas_une_campagne_deja_envoyee(): void
    {
        Mail::fake();
        $campagne = NewsletterCampaign::factory()->create([
            'sent_at' => now()->subDay(),
            'recipients_count' => 5,
        ]);
        NewsletterSubscriber::factory()->create(['confirmed_at' => now(), 'unsubscribed_at' => null]);

        (new SendNewsletterCampaignJob($campagne))->handle();

        Mail::assertNothingSent();
        $this->assertSame(5, $campagne->fresh()->recipients_count);
    }

    public function test_l_action_envoyer_met_en_file_le_job_d_envoi(): void
    {
        Queue::fake();
        $this->actingAs(User::factory()->admin()->create());
        $campagne = NewsletterCampaign::factory()->create();

        Livewire::test(ListNewsletterCampaigns::class)
            ->callTableAction('send', $campagne);

        Queue::assertPushed(SendNewsletterCampaignJob::class, fn (SendNewsletterCampaignJob $job) => $job->campaign->is($campagne));
    }

    public function test_l_action_envoyer_n_est_pas_visible_sur_une_campagne_deja_envoyee(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $campagne = NewsletterCampaign::factory()->create(['sent_at' => now()]);

        Livewire::test(ListNewsletterCampaigns::class)
            ->assertTableActionHidden('send', $campagne);
    }
}
