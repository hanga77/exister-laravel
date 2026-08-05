<?php

namespace Tests\Feature\Webhooks;

use App\Enums\DonationChannel;
use App\Enums\DonationStatus;
use App\Enums\MembershipStatus;
use App\Models\Donation;
use App\Models\Membership;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CamPayWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_webhook_confirme_un_don_reussi_apres_relecture_serveur(): void
    {
        $don = Donation::factory()->create([
            'provider_reference' => 'CAMPAY-REF-1',
            'status' => DonationStatus::Pending,
            'channel' => DonationChannel::MobileMoney,
        ]);

        Http::fake([
            '*/api/token/' => Http::response(['token' => 'fake-token'], 200),
            '*/api/transaction/*' => Http::response(['status' => 'SUCCESSFUL'], 200),
        ]);

        $this->postJson('/webhooks/campay', ['reference' => 'CAMPAY-REF-1', 'status' => 'SUCCESSFUL'])
            ->assertOk();

        $this->assertSame(DonationStatus::Successful, $don->fresh()->status);
    }

    public function test_le_webhook_ignore_le_statut_qu_il_pretend_envoyer_et_relit_toujours_le_serveur(): void
    {
        $don = Donation::factory()->create([
            'provider_reference' => 'CAMPAY-REF-2',
            'status' => DonationStatus::Pending,
            'channel' => DonationChannel::MobileMoney,
        ]);

        Http::fake([
            '*/api/token/' => Http::response(['token' => 'fake-token'], 200),
            '*/api/transaction/*' => Http::response(['status' => 'FAILED'], 200),
        ]);

        // Le webhook prétend "SUCCESSFUL", mais la relecture serveur dit "FAILED" :
        // c'est la relecture qui doit gagner.
        $this->postJson('/webhooks/campay', ['reference' => 'CAMPAY-REF-2', 'status' => 'SUCCESSFUL'])
            ->assertOk();

        $this->assertSame(DonationStatus::Failed, $don->fresh()->status);
    }

    public function test_le_webhook_est_idempotent_sur_un_don_deja_confirme(): void
    {
        $don = Donation::factory()->create([
            'provider_reference' => 'CAMPAY-REF-3',
            'status' => DonationStatus::Successful,
            'paid_at' => now()->subDay(),
            'channel' => DonationChannel::MobileMoney,
        ]);
        $paidAtOriginal = $don->paid_at;

        Http::fake([
            '*/api/token/' => Http::response(['token' => 'fake-token'], 200),
            '*/api/transaction/*' => Http::response(['status' => 'SUCCESSFUL'], 200),
        ]);

        $this->postJson('/webhooks/campay', ['reference' => 'CAMPAY-REF-3', 'status' => 'SUCCESSFUL'])
            ->assertOk();

        $this->assertTrue($don->fresh()->paid_at->equalTo($paidAtOriginal));
    }

    public function test_le_webhook_renvoie_404_pour_une_reference_inconnue(): void
    {
        Http::fake(['*/api/token/' => Http::response(['token' => 'fake-token'], 200)]);

        $this->postJson('/webhooks/campay', ['reference' => 'INEXISTANTE', 'status' => 'SUCCESSFUL'])
            ->assertNotFound();
    }

    public function test_le_webhook_confirme_aussi_une_adhesion_apres_relecture_serveur(): void
    {
        Mail::fake();
        $adhesion = Membership::factory()->create([
            'provider_reference' => 'CAMPAY-MEMBERSHIP-REF-1',
            'status' => MembershipStatus::Pending,
        ]);

        Http::fake([
            '*/api/token/' => Http::response(['token' => 'fake-token'], 200),
            '*/api/transaction/*' => Http::response(['status' => 'SUCCESSFUL'], 200),
        ]);

        $this->postJson('/webhooks/campay', ['reference' => 'CAMPAY-MEMBERSHIP-REF-1', 'status' => 'SUCCESSFUL'])
            ->assertOk();

        $this->assertSame(MembershipStatus::Active, $adhesion->fresh()->status);
    }
}
