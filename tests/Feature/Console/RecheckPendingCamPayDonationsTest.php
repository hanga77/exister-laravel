<?php

namespace Tests\Feature\Console;

use App\Enums\DonationChannel;
use App\Enums\DonationStatus;
use App\Enums\MembershipStatus;
use App\Models\Donation;
use App\Models\Membership;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RecheckPendingCamPayDonationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirme_un_don_pending_ancien_dont_le_paiement_a_reellement_reussi(): void
    {
        $don = Donation::factory()->create([
            'provider_reference' => 'CAMPAY-OLD-1',
            'status' => DonationStatus::Pending,
            'channel' => DonationChannel::MobileMoney,
            'created_at' => now()->subMinutes(10),
        ]);

        Http::fake([
            '*/api/token/' => Http::response(['token' => 'fake-token'], 200),
            '*/api/transaction/*' => Http::response(['status' => 'SUCCESSFUL'], 200),
        ]);

        $this->artisan('donations:recheck-pending-campay')->assertExitCode(0);

        $this->assertSame(DonationStatus::Successful, $don->fresh()->status);
    }

    public function test_ignore_les_dons_pending_trop_recents(): void
    {
        $don = Donation::factory()->create([
            'provider_reference' => 'CAMPAY-RECENT-1',
            'status' => DonationStatus::Pending,
            'channel' => DonationChannel::MobileMoney,
            'created_at' => now(),
        ]);

        Http::fake(['*' => Http::response([], 500)]);

        $this->artisan('donations:recheck-pending-campay')->assertExitCode(0);

        $this->assertSame(DonationStatus::Pending, $don->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_ignore_les_dons_paypal_pending(): void
    {
        $don = Donation::factory()->create([
            'provider_reference' => 'PAYPAL-1',
            'status' => DonationStatus::Pending,
            'channel' => DonationChannel::Paypal,
            'created_at' => now()->subMinutes(10),
        ]);

        Http::fake(['*' => Http::response([], 500)]);

        $this->artisan('donations:recheck-pending-campay')->assertExitCode(0);

        $this->assertSame(DonationStatus::Pending, $don->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_l_echec_d_un_don_n_empeche_pas_la_reverification_des_autres(): void
    {
        $donEnEchec = Donation::factory()->create([
            'provider_reference' => 'CAMPAY-BOOM',
            'status' => DonationStatus::Pending,
            'channel' => DonationChannel::MobileMoney,
            'created_at' => now()->subMinutes(10),
        ]);

        $donOk = Donation::factory()->create([
            'provider_reference' => 'CAMPAY-OK',
            'status' => DonationStatus::Pending,
            'channel' => DonationChannel::MobileMoney,
            'created_at' => now()->subMinutes(10),
        ]);

        Http::fake([
            '*/api/token/' => Http::response(['token' => 'fake-token'], 200),
            '*/api/transaction/CAMPAY-BOOM/' => Http::response(['detail' => 'erreur serveur'], 500),
            '*/api/transaction/CAMPAY-OK/' => Http::response(['status' => 'SUCCESSFUL'], 200),
        ]);

        $this->artisan('donations:recheck-pending-campay')->assertExitCode(0);

        $this->assertSame(DonationStatus::Pending, $donEnEchec->fresh()->status);
        $this->assertSame(DonationStatus::Successful, $donOk->fresh()->status);
    }

    public function test_confirme_une_adhesion_pending_ancienne_dont_le_paiement_a_reellement_reussi(): void
    {
        Mail::fake();
        $adhesion = Membership::factory()->create([
            'provider_reference' => 'CAMPAY-MEMBERSHIP-OLD-1',
            'status' => MembershipStatus::Pending,
            'channel' => DonationChannel::MobileMoney,
            'created_at' => now()->subMinutes(10),
        ]);

        Http::fake([
            '*/api/token/' => Http::response(['token' => 'fake-token'], 200),
            '*/api/transaction/*' => Http::response(['status' => 'SUCCESSFUL'], 200),
        ]);

        $this->artisan('donations:recheck-pending-campay')->assertExitCode(0);

        $this->assertSame(MembershipStatus::Active, $adhesion->fresh()->status);
    }

    public function test_ignore_les_adhesions_pending_trop_recentes(): void
    {
        $adhesion = Membership::factory()->create([
            'provider_reference' => 'CAMPAY-MEMBERSHIP-RECENT-1',
            'status' => MembershipStatus::Pending,
            'channel' => DonationChannel::MobileMoney,
            'created_at' => now(),
        ]);

        Http::fake(['*' => Http::response([], 500)]);

        $this->artisan('donations:recheck-pending-campay')->assertExitCode(0);

        $this->assertSame(MembershipStatus::Pending, $adhesion->fresh()->status);
        Http::assertNothingSent();
    }
}
