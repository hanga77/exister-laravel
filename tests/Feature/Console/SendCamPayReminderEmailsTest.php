<?php

namespace Tests\Feature\Console;

use App\Enums\DonationPledgeStatus;
use App\Mail\DonationReminder;
use App\Models\DonationPledge;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SendCamPayReminderEmailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_envoie_un_rappel_pour_un_engagement_du_et_avance_la_prochaine_date(): void
    {
        Mail::fake();
        Http::fake([
            '*/api/token/' => Http::response(['token' => 'fake-token'], 200),
            '*/api/get_payment_link/' => Http::response([
                'link' => 'https://demo.campay.net/pay/reminder',
                'reference' => 'CAMPAY-REMINDER-1',
            ], 200),
        ]);

        $engagement = DonationPledge::factory()->create([
            'status' => DonationPledgeStatus::Active,
            'next_reminder_at' => now()->subDay(),
        ]);

        $originalNextReminderAt = $engagement->next_reminder_at->copy();

        $this->artisan('donations:send-campay-reminders')->assertExitCode(0);

        Mail::assertSent(DonationReminder::class, fn (DonationReminder $mail) => $mail->pledge->is($engagement));

        $this->assertDatabaseCount('donations', 1);
        $this->assertTrue($engagement->fresh()->next_reminder_at->isSameDay($originalNextReminderAt->addMonthNoOverflow()));
    }

    public function test_l_email_de_rappel_se_rend_reellement(): void
    {
        // Sans Mail::fake() : Mail::fake() n'effectue jamais de rendu reel, donc ce test
        // est le seul filet contre une vue mail qui casse silencieusement (composant
        // <x-mail::message> non resolu par exemple).
        $engagement = DonationPledge::factory()->create(['donor_name' => 'Awa Ndiaye']);

        $rendu = (new DonationReminder($engagement, 'https://example.com/pay'))->render();

        $this->assertStringContainsString('Bonjour Awa Ndiaye', $rendu);
    }

    public function test_n_envoie_rien_pour_un_engagement_annule(): void
    {
        Mail::fake();

        DonationPledge::factory()->create([
            'status' => DonationPledgeStatus::Cancelled,
            'next_reminder_at' => now()->subDay(),
        ]);

        $this->artisan('donations:send-campay-reminders')->assertExitCode(0);

        Mail::assertNothingSent();
    }

    public function test_n_envoie_rien_pour_un_engagement_pas_encore_du(): void
    {
        Mail::fake();

        DonationPledge::factory()->create([
            'status' => DonationPledgeStatus::Active,
            'next_reminder_at' => now()->addWeek(),
        ]);

        $this->artisan('donations:send-campay-reminders')->assertExitCode(0);

        Mail::assertNothingSent();
    }

    public function test_l_echec_d_un_engagement_n_empeche_pas_le_rappel_des_autres_et_ne_fait_pas_avancer_sa_date(): void
    {
        Mail::fake();
        Http::fake([
            '*/api/token/' => Http::response(['token' => 'fake-token'], 200),
            '*/api/get_payment_link/' => Http::sequence()
                ->push(['detail' => 'erreur serveur'], 500)
                ->push([
                    'link' => 'https://demo.campay.net/pay/reminder-ok',
                    'reference' => 'CAMPAY-REMINDER-OK',
                ], 200),
        ]);

        $engagementEnEchec = DonationPledge::factory()->create([
            'status' => DonationPledgeStatus::Active,
            'next_reminder_at' => now()->subDay(),
        ]);
        $dateOriginaleEnEchec = $engagementEnEchec->next_reminder_at->copy();

        $engagementOk = DonationPledge::factory()->create([
            'status' => DonationPledgeStatus::Active,
            'next_reminder_at' => now()->subDay(),
        ]);

        $this->artisan('donations:send-campay-reminders')->assertExitCode(0);

        Mail::assertSent(DonationReminder::class, fn (DonationReminder $mail) => $mail->pledge->is($engagementOk));
        Mail::assertNotSent(DonationReminder::class, fn (DonationReminder $mail) => $mail->pledge->is($engagementEnEchec));

        $this->assertTrue($engagementEnEchec->fresh()->next_reminder_at->isSameDay($dateOriginaleEnEchec));
        $this->assertDatabaseCount('donations', 1);
    }
}
