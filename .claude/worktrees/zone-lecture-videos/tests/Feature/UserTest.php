<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_code_de_parrainage_est_genere_a_la_creation(): void
    {
        $user = User::factory()->create();

        $this->assertNotNull($user->referral_code);
        $this->assertSame(8, strlen($user->referral_code));
    }

    public function test_le_role_par_defaut_est_membre(): void
    {
        $user = User::factory()->create();

        $this->assertSame(UserRole::Member, $user->role);
    }

    public function test_un_membre_peut_etre_parraine(): void
    {
        $parrain = User::factory()->create();
        $filleul = User::factory()->referredBy($parrain)->create();

        $this->assertTrue($filleul->referrer->is($parrain));
        $this->assertTrue($parrain->referrals->first()->is($filleul));
    }
}
