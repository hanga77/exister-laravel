<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Setting;
use App\Models\TeamMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DefaultImageTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): string
    {
        return __DIR__.'/../fixtures/test-image.jpg';
    }

    public function test_default_avatar_url_retombe_sur_le_svg_integre_sans_photo_admin(): void
    {
        $setting = Setting::current();

        $this->assertStringContainsString('placeholder-avatar.svg', $setting->defaultAvatarUrl());
    }

    public function test_default_placeholder_url_retombe_sur_le_svg_integre_sans_photo_admin(): void
    {
        $setting = Setting::current();

        $this->assertStringContainsString('placeholder-content.svg', $setting->defaultPlaceholderUrl());
    }

    public function test_default_avatar_url_utilise_la_photo_uploadee_par_l_admin_si_presente(): void
    {
        $setting = Setting::current();
        $setting->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('default_avatar');

        $this->assertStringNotContainsString('placeholder-avatar.svg', $setting->defaultAvatarUrl());
    }

    public function test_un_projet_sans_image_affiche_l_image_par_defaut(): void
    {
        $projet = Project::factory()->create(['is_published' => true]);

        $this->get(route('projects.show', $projet->slug))
            ->assertOk()
            ->assertSee('placeholder-content.svg', false);
    }

    public function test_un_membre_d_equipe_sans_photo_affiche_l_avatar_par_defaut(): void
    {
        TeamMember::factory()->create(['is_leadership' => true]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('placeholder-avatar.svg', false);
    }
}
