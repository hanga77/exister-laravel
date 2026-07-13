<?php

namespace Tests\Feature;

use App\Enums\DonationStatus;
use App\Models\ContactMessage;
use App\Models\Donation;
use App\Models\Membership;
use App\Models\NewsletterSubscriber;
use App\Models\Project;
use App\Models\User;
use App\Models\Volunteer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EngagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_montant_collecte_ne_compte_que_les_dons_reussis(): void
    {
        $projet = Project::factory()->create();
        Donation::factory()->for($projet)->create([
            'amount' => 10000, 'status' => DonationStatus::Successful,
        ]);
        Donation::factory()->for($projet)->create([
            'amount' => 5000, 'status' => DonationStatus::Pending,
        ]);
        Donation::factory()->for($projet)->create([
            'amount' => 3000, 'status' => DonationStatus::Failed,
        ]);

        $this->assertSame('10000.00', $projet->collectedAmount());
    }

    public function test_la_reference_d_un_don_est_unique(): void
    {
        $a = Donation::factory()->create();
        $b = Donation::factory()->create();

        $this->assertNotSame($a->reference, $b->reference);
    }

    public function test_une_adhesion_appartient_a_un_utilisateur(): void
    {
        $membre = User::factory()->create();
        $adhesion = Membership::factory()->for($membre)->create();

        $this->assertTrue($adhesion->user->is($membre));
    }

    public function test_les_autres_entites_se_creent(): void
    {
        $this->assertNotNull(Volunteer::factory()->create()->full_name);
        $this->assertNotNull(NewsletterSubscriber::factory()->create()->token);
        $this->assertNotNull(ContactMessage::factory()->create()->message);
    }
}
