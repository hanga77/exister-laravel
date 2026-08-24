<?php

namespace Tests\Feature;

use App\Filament\Resources\Activities\Pages\EditActivity;
use App\Filament\Resources\Centers\Pages\EditCenter;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Models\Activity;
use App\Models\Center;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VideoAdminFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_le_lien_video_d_un_projet_est_enregistre(): void
    {
        $projet = Project::factory()->hasAttached(Center::factory())->create();

        Livewire::test(EditProject::class, ['record' => $projet->getRouteKey()])
            ->fillForm(['video_url' => 'https://youtu.be/dQw4w9WgXcQ'])
            ->call('save');

        $this->assertSame('https://youtu.be/dQw4w9WgXcQ', $projet->fresh()->video_url);
    }

    public function test_le_lien_video_d_un_centre_est_enregistre(): void
    {
        $centre = Center::factory()->create();

        Livewire::test(EditCenter::class, ['record' => $centre->getRouteKey()])
            ->fillForm(['video_url' => 'https://vimeo.com/76979871'])
            ->call('save');

        $this->assertSame('https://vimeo.com/76979871', $centre->fresh()->video_url);
    }

    public function test_le_lien_video_d_une_activite_est_enregistre(): void
    {
        $activite = Activity::factory()->create();

        Livewire::test(EditActivity::class, ['record' => $activite->getRouteKey()])
            ->fillForm(['video_url' => 'https://youtu.be/dQw4w9WgXcQ'])
            ->call('save');

        $this->assertSame('https://youtu.be/dQw4w9WgXcQ', $activite->fresh()->video_url);
    }
}
