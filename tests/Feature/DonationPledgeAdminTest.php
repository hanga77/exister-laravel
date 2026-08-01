<?php

namespace Tests\Feature;

use App\Enums\DonationPledgeStatus;
use App\Filament\Resources\DonationPledges\Pages\ListDonationPledges;
use App\Models\DonationPledge;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DonationPledgeAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_l_action_annuler_passe_un_engagement_actif_a_annule(): void
    {
        $engagement = DonationPledge::factory()->create(['status' => DonationPledgeStatus::Active]);

        Livewire::test(ListDonationPledges::class)
            ->callTableAction('cancel', $engagement);

        $this->assertSame(DonationPledgeStatus::Cancelled, $engagement->fresh()->status);
    }

    public function test_l_action_annuler_n_est_pas_visible_sur_un_engagement_deja_annule(): void
    {
        $engagement = DonationPledge::factory()->create(['status' => DonationPledgeStatus::Cancelled]);

        Livewire::test(ListDonationPledges::class)
            ->assertTableActionHidden('cancel', $engagement);
    }
}
