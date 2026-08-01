<?php

namespace Tests\Feature\Console;

use App\Enums\DonationChannel;
use App\Enums\DonationStatus;
use App\Models\Donation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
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
}
