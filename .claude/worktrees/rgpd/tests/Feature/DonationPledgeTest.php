<?php

namespace Tests\Feature;

use App\Enums\DonationChannel;
use App\Enums\DonationPledgeStatus;
use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Models\DonationPledge;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonationPledgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_engagement_a_un_statut_actif_par_defaut(): void
    {
        $engagement = DonationPledge::factory()->create();

        $this->assertSame(DonationPledgeStatus::Active, $engagement->status);
    }

    public function test_un_engagement_peut_etre_lie_a_un_projet(): void
    {
        $projet = Project::factory()->create();
        $engagement = DonationPledge::factory()->for($projet)->create();

        $this->assertTrue($engagement->project->is($projet));
    }

    public function test_un_engagement_a_plusieurs_dons(): void
    {
        $engagement = DonationPledge::factory()->create();
        Donation::factory()->for($engagement, 'pledge')->count(2)->create();

        $this->assertCount(2, $engagement->donations);
    }

    public function test_un_don_peut_reference_un_engagement_et_une_reference_prestataire(): void
    {
        $engagement = DonationPledge::factory()->create();
        $don = Donation::factory()->for($engagement, 'pledge')->create([
            'provider_reference' => 'CP-abc123',
            'status' => DonationStatus::Successful,
            'channel' => DonationChannel::MobileMoney,
        ]);

        $this->assertTrue($don->pledge->is($engagement));
        $this->assertSame('CP-abc123', $don->provider_reference);
    }
}
