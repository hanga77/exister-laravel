<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Page;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_seed_est_complet_et_idempotent(): void
    {
        $this->seed();
        $this->seed(); // seconde exécution : aucun doublon

        $this->assertSame(1, User::where('email', 'admin@exister-org.com')->count());
        $this->assertSame(UserRole::Admin, User::where('email', 'admin@exister-org.com')->first()->role);
        $this->assertSame(4, Project::count());
        $this->assertNotNull(Page::where('slug', 'a-propos')->first());
    }
}
