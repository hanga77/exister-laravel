<?php

namespace Tests\Feature;

use App\Enums\MembershipStatus;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UserMembershipColumnTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_la_liste_des_utilisateurs_affiche_le_statut_d_adhesion(): void
    {
        $membre = User::factory()->create(['name' => 'Marie Curie']);
        Membership::factory()->for($membre)->create(['status' => MembershipStatus::Active]);

        Livewire::test(ListUsers::class)
            ->assertSee('Marie Curie')
            ->assertSee('Active');
    }

    public function test_la_liste_des_utilisateurs_affiche_aucune_adhesion_pour_un_non_membre(): void
    {
        User::factory()->create(['name' => 'Jean Dupont']);

        Livewire::test(ListUsers::class)
            ->assertSee('Jean Dupont')
            ->assertSee('Aucune');
    }

    public function test_la_liste_des_utilisateurs_affiche_expiree_pour_une_adhesion_active_mais_perimee(): void
    {
        $membre = User::factory()->create(['name' => 'Paul Biya Junior']);
        Membership::factory()->for($membre)->create([
            'status' => MembershipStatus::Active,
            'expires_at' => now()->subMonth(),
        ]);

        Livewire::test(ListUsers::class)
            ->assertSee('Paul Biya Junior')
            ->assertSee('Expirée');
    }
}
