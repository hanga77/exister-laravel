<?php

namespace Tests\Feature;

use App\Filament\Resources\InKindDonations\Pages\CreateInKindDonation;
use App\Models\Center;
use App\Models\InKindDonation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class InKindDonationTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_admin_peut_enregistrer_un_don_en_nature(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $centre = Center::factory()->create();

        Livewire::test(CreateInKindDonation::class)
            ->fillForm([
                'donor_name' => 'Marie Curie',
                'description' => 'Riz',
                'quantity' => '50 kg',
                'received_at' => '2026-08-27',
                'center_id' => $centre->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('in_kind_donations', [
            'donor_name' => 'Marie Curie',
            'description' => 'Riz',
            'quantity' => '50 kg',
            'center_id' => $centre->id,
        ]);
    }

    public function test_un_don_en_nature_peut_etre_anonyme(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateInKindDonation::class)
            ->fillForm([
                'donor_name' => '',
                'description' => 'Vêtements enfants',
                'received_at' => '2026-08-27',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('in_kind_donations', [
            'description' => 'Vêtements enfants',
        ]);
    }

    public function test_le_formulaire_admin_exige_une_description_et_une_date_de_reception(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateInKindDonation::class)
            ->fillForm([
                'description' => '',
                'received_at' => '',
            ])
            ->call('create')
            ->assertHasFormErrors(['description' => 'required', 'received_at' => 'required']);
    }

    public function test_un_don_en_nature_appartient_optionnellement_a_un_centre(): void
    {
        $don = InKindDonation::factory()->create(['center_id' => null]);

        $this->assertNull($don->center);
    }
}
