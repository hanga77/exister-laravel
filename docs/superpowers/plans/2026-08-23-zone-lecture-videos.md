# Zone de lecture des vidéos — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Permettre à un admin d'ajouter une vidéo (lien YouTube/Vimeo ou fichier uploadé) sur les fiches `Project`, `Center` et `Activity`, avec un lecteur unifié affiché sur les pages publiques, et faire remonter la vidéo d'un `Center` dans la Galerie publique.

**Architecture:** Un helper `App\Support\VideoEmbed` isole la logique de parsing d'URL (testable indépendamment) ; un partial Blade `partials/video-player.blade.php` encapsule tout le rendu (iframe, `<video>` natif, ou rien) et s'auto-masque si aucune vidéo n'est présente, ce qui permet de l'inclure sans condition partout où il est utilisé.

**Tech Stack:** Laravel 12, Filament 4, Spatie MediaLibrary, PHPUnit.

**Spec:** `docs/superpowers/specs/2026-08-21-zone-lecture-videos-design.md`

## Global Constraints

- Tout le texte visible est en français.
- Tests PHPUnit (pas Pest), `RefreshDatabase`, base `Tests\TestCase`, tests admin dans `tests/Feature/`, tests publics dans `tests/Feature/Public/`.
- Une seule vidéo par fiche (`Project`, `Center`, `Activity`) : colonne `video_url` (string, nullable) + collection MediaLibrary `video` en `singleFile()`.
- Lien mal formé/non reconnu → aucun rendu d'iframe cassé, pas d'erreur.
- Vidéo de `Project`/`Activity` n'apparaît jamais dans la Galerie publique — seule celle du `Center` actif y apparaît (mélangée aux photos, avec un badge ▶).
- Modèles : `protected $guarded = [];` (pattern déjà en place).
- Namespaces Filament v4 (`Filament\Forms\Components\*`).

---

### Task 1: Colonnes, collections média, et helper de parsing d'URL

**Files:**
- Create: `database/migrations/2026_08_23_000001_add_video_url_to_projects_centers_activities_tables.php`
- Modify: `app/Models/Project.php`
- Modify: `app/Models/Center.php`
- Modify: `app/Models/Activity.php`
- Create: `app/Support/VideoEmbed.php`
- Test: `tests/Feature/Support/VideoEmbedTest.php`

**Interfaces:**
- Produces: `App\Support\VideoEmbed::embedUrl(?string $url): ?string` (retourne l'URL d'embed YouTube/Vimeo, ou `null` si absent/non reconnu). Consommé par le partial `video-player` créé en Task 3.
- Produces: collection MediaLibrary `video` (`singleFile()`) sur `Project`, `Center`, `Activity`, colonne `video_url` sur les 3 tables. Consommés par Task 2 (formulaires admin) et Tasks 3-5 (vues publiques).

- [ ] **Step 1: Write the failing test**

```php
<?php

namespace Tests\Feature\Support;

use App\Support\VideoEmbed;
use Tests\TestCase;

class VideoEmbedTest extends TestCase
{
    public function test_embedUrl_reconnait_un_lien_youtube_watch(): void
    {
        $this->assertSame(
            'https://www.youtube.com/embed/dQw4w9WgXcQ',
            VideoEmbed::embedUrl('https://www.youtube.com/watch?v=dQw4w9WgXcQ')
        );
    }

    public function test_embedUrl_reconnait_un_lien_youtu_be(): void
    {
        $this->assertSame(
            'https://www.youtube.com/embed/dQw4w9WgXcQ',
            VideoEmbed::embedUrl('https://youtu.be/dQw4w9WgXcQ')
        );
    }

    public function test_embedUrl_reconnait_un_lien_vimeo(): void
    {
        $this->assertSame(
            'https://player.vimeo.com/video/76979871',
            VideoEmbed::embedUrl('https://vimeo.com/76979871')
        );
    }

    public function test_embedUrl_retourne_null_pour_un_lien_non_reconnu(): void
    {
        $this->assertNull(VideoEmbed::embedUrl('https://example.com/pas-une-video'));
    }

    public function test_embedUrl_retourne_null_pour_une_valeur_vide(): void
    {
        $this->assertNull(VideoEmbed::embedUrl(null));
        $this->assertNull(VideoEmbed::embedUrl(''));
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=VideoEmbedTest`
Expected: FAIL (la classe `App\Support\VideoEmbed` n'existe pas).

- [ ] **Step 3: Create `app/Support/VideoEmbed.php`**

```php
<?php

namespace App\Support;

final class VideoEmbed
{
    public static function embedUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $url, $matches)) {
            return "https://www.youtube.com/embed/{$matches[1]}";
        }

        if (preg_match('/vimeo\.com\/(\d+)/', $url, $matches)) {
            return "https://player.vimeo.com/video/{$matches[1]}";
        }

        return null;
    }
}
```

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=VideoEmbedTest`
Expected: PASS (5 tests)

- [ ] **Step 5: Create `database/migrations/2026_08_23_000001_add_video_url_to_projects_centers_activities_tables.php`**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('video_url')->nullable();
        });

        Schema::table('centers', function (Blueprint $table) {
            $table->string('video_url')->nullable();
        });

        Schema::table('activities', function (Blueprint $table) {
            $table->string('video_url')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn('video_url');
        });

        Schema::table('centers', function (Blueprint $table) {
            $table->dropColumn('video_url');
        });

        Schema::table('activities', function (Blueprint $table) {
            $table->dropColumn('video_url');
        });
    }
};
```

- [ ] **Step 6: Modify `app/Models/Project.php`**

Trouver la méthode `registerMediaCollections()` :

```php
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('featured')->singleFile();
        $this->addMediaCollection('gallery');
    }
```

La remplacer par :

```php
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('featured')->singleFile();
        $this->addMediaCollection('gallery');
        $this->addMediaCollection('video')->singleFile();
    }
```

- [ ] **Step 7: Modify `app/Models/Center.php`**

Trouver la méthode `registerMediaCollections()` :

```php
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('gallery');
        $this->addMediaCollection('manager_photo')->singleFile();
    }
```

La remplacer par :

```php
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('gallery');
        $this->addMediaCollection('manager_photo')->singleFile();
        $this->addMediaCollection('video')->singleFile();
    }
```

- [ ] **Step 8: Modify `app/Models/Activity.php`**

Trouver la méthode `registerMediaCollections()` :

```php
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('gallery');
    }
```

La remplacer par :

```php
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('gallery');
        $this->addMediaCollection('video')->singleFile();
    }
```

- [ ] **Step 9: Run the full test suite**

Run: `php artisan test`
Expected: PASS (toutes les tests précédents + les 5 nouveaux, aucune régression)

- [ ] **Step 10: Commit**

```bash
git add database/migrations/2026_08_23_000001_add_video_url_to_projects_centers_activities_tables.php app/Models/Project.php app/Models/Center.php app/Models/Activity.php app/Support/VideoEmbed.php tests/Feature/Support/VideoEmbedTest.php
git commit -m "feat: colonnes video_url et collection media video sur Project, Center, Activity"
```

---

### Task 2: Champs vidéo dans les formulaires admin

**Files:**
- Modify: `app/Filament/Resources/Projects/Schemas/ProjectForm.php`
- Modify: `app/Filament/Resources/Centers/Schemas/CenterForm.php`
- Modify: `app/Filament/Resources/Activities/Schemas/ActivityForm.php`
- Test: `tests/Feature/VideoAdminFormTest.php`

**Interfaces:**
- Consumes: colonnes/collections produites en Task 1.

- [ ] **Step 1: Write the failing test**

```php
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
        $projet = Project::factory()->create();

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
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=VideoAdminFormTest`
Expected: FAIL (le champ `video_url` n'existe pas dans les formulaires Filament, `fillForm` échoue silencieusement à le renseigner).

- [ ] **Step 3: Modify `app/Filament/Resources/Projects/Schemas/ProjectForm.php`**

Ajouter l'import :
```php
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
```
(déjà présent — vérifier qu'il l'est, sinon l'ajouter).

Remplacer :
```php
            SpatieMediaLibraryFileUpload::make('gallery')
                ->label('Images secondaires')
                ->collection('gallery')
                ->image()
                ->multiple()
                ->reorderable(),
        ]);
```
par :
```php
            SpatieMediaLibraryFileUpload::make('gallery')
                ->label('Images secondaires')
                ->collection('gallery')
                ->image()
                ->multiple()
                ->reorderable(),
            TextInput::make('video_url')
                ->label('Lien vidéo (YouTube/Vimeo)')
                ->url(),
            SpatieMediaLibraryFileUpload::make('video')
                ->label('Vidéo (fichier)')
                ->collection('video')
                ->acceptedFileTypes(['video/mp4', 'video/quicktime']),
        ]);
```

- [ ] **Step 4: Modify `app/Filament/Resources/Centers/Schemas/CenterForm.php`**

Remplacer :
```php
                SpatieMediaLibraryFileUpload::make('gallery')
                    ->label('Galerie photos du lieu')
                    ->collection('gallery')
                    ->image()
                    ->multiple()
                    ->reorderable()
                    ->columnSpanFull(),
            ]);
```
par :
```php
                SpatieMediaLibraryFileUpload::make('gallery')
                    ->label('Galerie photos du lieu')
                    ->collection('gallery')
                    ->image()
                    ->multiple()
                    ->reorderable()
                    ->columnSpanFull(),
                TextInput::make('video_url')
                    ->label('Lien vidéo (YouTube/Vimeo)')
                    ->url(),
                SpatieMediaLibraryFileUpload::make('video')
                    ->label('Vidéo (fichier)')
                    ->collection('video')
                    ->acceptedFileTypes(['video/mp4', 'video/quicktime']),
            ]);
```

- [ ] **Step 5: Modify `app/Filament/Resources/Activities/Schemas/ActivityForm.php`**

Remplacer :
```php
                SpatieMediaLibraryFileUpload::make('gallery')
                    ->label('Photos')
                    ->collection('gallery')
                    ->image()
                    ->multiple()
                    ->reorderable()
                    ->columnSpanFull(),
            ]);
```
par :
```php
                SpatieMediaLibraryFileUpload::make('gallery')
                    ->label('Photos')
                    ->collection('gallery')
                    ->image()
                    ->multiple()
                    ->reorderable()
                    ->columnSpanFull(),
                TextInput::make('video_url')
                    ->label('Lien vidéo (YouTube/Vimeo)')
                    ->url(),
                SpatieMediaLibraryFileUpload::make('video')
                    ->label('Vidéo (fichier)')
                    ->collection('video')
                    ->acceptedFileTypes(['video/mp4', 'video/quicktime']),
            ]);
```

- [ ] **Step 6: Run test to verify it passes**

Run: `php artisan test --filter=VideoAdminFormTest`
Expected: PASS (3 tests)

- [ ] **Step 7: Commit**

```bash
git add app/Filament/Resources/Projects/Schemas/ProjectForm.php app/Filament/Resources/Centers/Schemas/CenterForm.php app/Filament/Resources/Activities/Schemas/ActivityForm.php tests/Feature/VideoAdminFormTest.php
git commit -m "feat: champs video (lien ou fichier) dans les formulaires admin Projet/Centre/Activite"
```

---

### Task 3: Lecteur vidéo + intégration sur la fiche Projet

**Files:**
- Create: `resources/views/partials/video-player.blade.php`
- Modify: `resources/views/projects/show.blade.php`
- Test: `tests/Feature/Public/VideoPlayerTest.php`

**Interfaces:**
- Consumes: `App\Support\VideoEmbed::embedUrl()` (Task 1).
- Produces: partial réutilisable `@include('partials.video-player', ['videoUrl' => ..., 'videoFileUrl' => ...])`, consommé par Task 4 et Task 5.

- [ ] **Step 1: Write the failing test**

```php
<?php

namespace Tests\Feature\Public;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VideoPlayerTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): string
    {
        return __DIR__.'/../../fixtures/test-image.jpg';
    }

    public function test_la_fiche_projet_affiche_le_lecteur_pour_un_lien_youtube(): void
    {
        $projet = Project::factory()->create(['video_url' => 'https://youtu.be/dQw4w9WgXcQ', 'is_published' => true]);

        $this->get(route('projects.show', $projet->slug))
            ->assertOk()
            ->assertSee('https://www.youtube.com/embed/dQw4w9WgXcQ', false);
    }

    public function test_la_fiche_projet_affiche_le_lecteur_pour_un_fichier_uploade(): void
    {
        $projet = Project::factory()->create(['is_published' => true]);
        $projet->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('video');

        $this->get(route('projects.show', $projet->slug))
            ->assertOk()
            ->assertSee($projet->getFirstMediaUrl('video'), false);
    }

    public function test_la_fiche_projet_n_affiche_aucun_lecteur_sans_video(): void
    {
        $projet = Project::factory()->create(['video_url' => null, 'is_published' => true]);

        $response = $this->get(route('projects.show', $projet->slug));

        $response->assertOk();
        $this->assertStringNotContainsString('<iframe', $response->getContent());
        $this->assertStringNotContainsString('<video', $response->getContent());
    }

    public function test_la_fiche_projet_n_affiche_pas_d_iframe_pour_un_lien_mal_forme(): void
    {
        $projet = Project::factory()->create(['video_url' => 'https://example.com/pas-une-video', 'is_published' => true]);

        $response = $this->get(route('projects.show', $projet->slug));

        $response->assertOk();
        $this->assertStringNotContainsString('<iframe', $response->getContent());
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=VideoPlayerTest`
Expected: FAIL (le partial `partials.video-player` n'existe pas et n'est pas inclus dans la fiche projet).

- [ ] **Step 3: Create `resources/views/partials/video-player.blade.php`**

```blade
@php
    $embedUrl = \App\Support\VideoEmbed::embedUrl($videoUrl ?? null);
@endphp

@if ($embedUrl)
    <div class="relative mt-8 aspect-video overflow-hidden rounded-2xl shadow-sm">
        <iframe
            src="{{ $embedUrl }}"
            class="absolute inset-0 h-full w-full"
            frameborder="0"
            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
            allowfullscreen
        ></iframe>
    </div>
@elseif (! empty($videoFileUrl))
    <div class="mt-8 overflow-hidden rounded-2xl shadow-sm">
        <video controls class="w-full" src="{{ $videoFileUrl }}"></video>
    </div>
@endif
```

- [ ] **Step 4: Modify `resources/views/projects/show.blade.php`**

Remplacer :
```blade
        @if ($project->getMedia('gallery')->isNotEmpty())
            <div class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-3">
                @foreach ($project->getMedia('gallery') as $media)
                    <img src="{{ $media->getUrl() }}" alt="{{ $project->title }}" class="h-40 w-full rounded-xl object-cover">
                @endforeach
            </div>
        @endif

        @if ($project->centers->isNotEmpty())
```
par :
```blade
        @if ($project->getMedia('gallery')->isNotEmpty())
            <div class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-3">
                @foreach ($project->getMedia('gallery') as $media)
                    <img src="{{ $media->getUrl() }}" alt="{{ $project->title }}" class="h-40 w-full rounded-xl object-cover">
                @endforeach
            </div>
        @endif

        @include('partials.video-player', ['videoUrl' => $project->video_url, 'videoFileUrl' => $project->getFirstMediaUrl('video')])

        @if ($project->centers->isNotEmpty())
```

- [ ] **Step 5: Run test to verify it passes**

Run: `php artisan test --filter=VideoPlayerTest`
Expected: PASS (4 tests)

- [ ] **Step 6: Commit**

```bash
git add resources/views/partials/video-player.blade.php resources/views/projects/show.blade.php tests/Feature/Public/VideoPlayerTest.php
git commit -m "feat: lecteur video reutilisable, integre sur la fiche projet"
```

---

### Task 4: Intégration sur la fiche Centre (vidéo du centre + vidéos d'activités)

**Files:**
- Modify: `resources/views/centers/show.blade.php`
- Test: `tests/Feature/Public/CenterVideoTest.php`

**Interfaces:**
- Consumes: partial `partials/video-player` (Task 3).

- [ ] **Step 1: Write the failing test**

```php
<?php

namespace Tests\Feature\Public;

use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\Center;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CenterVideoTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_fiche_centre_affiche_le_lecteur_pour_la_video_du_centre(): void
    {
        $centre = Center::factory()->create(['video_url' => 'https://youtu.be/dQw4w9WgXcQ']);

        $this->get(route('centers.show', $centre->slug))
            ->assertOk()
            ->assertSee('https://www.youtube.com/embed/dQw4w9WgXcQ', false);
    }

    public function test_une_activite_avec_video_affiche_un_lien_voir_la_video(): void
    {
        $centre = Center::factory()->create();
        Activity::factory()->for($centre)->create([
            'title' => 'Distribution avec vidéo',
            'status' => ActivityStatus::Completed,
            'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
        ]);

        $response = $this->get(route('centers.show', $centre->slug));

        $response->assertOk()
            ->assertSee('Distribution avec vidéo')
            ->assertSee('Voir la vidéo')
            ->assertSee('https://www.youtube.com/embed/dQw4w9WgXcQ', false);
    }

    public function test_une_activite_sans_video_n_affiche_pas_de_lien(): void
    {
        $centre = Center::factory()->create();
        Activity::factory()->for($centre)->create([
            'title' => 'Distribution sans vidéo',
            'status' => ActivityStatus::Completed,
            'video_url' => null,
        ]);

        $this->get(route('centers.show', $centre->slug))
            ->assertOk()
            ->assertSee('Distribution sans vidéo')
            ->assertDontSee('Voir la vidéo');
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=CenterVideoTest`
Expected: FAIL (la fiche centre n'affiche ni la vidéo du centre, ni de lien pour les activités).

- [ ] **Step 3: Modify `resources/views/centers/show.blade.php`**

Remplacer :
```blade
        @if ($center->getMedia('gallery')->isNotEmpty())
            <div class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-3">
                @foreach ($center->getMedia('gallery') as $media)
                    <img src="{{ $media->getUrl() }}" alt="{{ $center->name }}" class="h-40 w-full rounded-xl object-cover">
                @endforeach
            </div>
        @endif

        @if ($center->manager_name || $center->getFirstMediaUrl('manager_photo'))
```
par :
```blade
        @if ($center->getMedia('gallery')->isNotEmpty())
            <div class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-3">
                @foreach ($center->getMedia('gallery') as $media)
                    <img src="{{ $media->getUrl() }}" alt="{{ $center->name }}" class="h-40 w-full rounded-xl object-cover">
                @endforeach
            </div>
        @endif

        @include('partials.video-player', ['videoUrl' => $center->video_url, 'videoFileUrl' => $center->getFirstMediaUrl('video')])

        @if ($center->manager_name || $center->getFirstMediaUrl('manager_photo'))
```

Puis remplacer les deux blocs d'activités (à mener et menées) :
```blade
        @if ($plannedActivities->isNotEmpty())
            <div class="mt-10 border-t border-brand-soft pt-8">
                <h2 class="text-xl font-semibold text-brand-dark">Activités à mener</h2>
                <ul class="mt-4 space-y-3">
                    @foreach ($plannedActivities as $activite)
                        <li class="rounded-2xl border border-brand-soft p-4">
                            <p class="font-semibold text-brand-dark">{{ $activite->title }}</p>
                            @if ($activite->date)
                                <p class="text-xs text-gray-500">{{ $activite->date->format('d/m/Y') }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($completedActivities->isNotEmpty())
            <div class="mt-10 border-t border-brand-soft pt-8">
                <h2 class="text-xl font-semibold text-brand-dark">Activités menées</h2>
                <ul class="mt-4 space-y-3">
                    @foreach ($completedActivities as $activite)
                        <li class="rounded-2xl border border-brand-soft p-4">
                            <p class="font-semibold text-brand-dark">{{ $activite->title }}</p>
                            @if ($activite->date)
                                <p class="text-xs text-gray-500">{{ $activite->date->format('d/m/Y') }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
```
par :
```blade
        @if ($plannedActivities->isNotEmpty())
            <div class="mt-10 border-t border-brand-soft pt-8">
                <h2 class="text-xl font-semibold text-brand-dark">Activités à mener</h2>
                <ul class="mt-4 space-y-3">
                    @foreach ($plannedActivities as $activite)
                        <li class="rounded-2xl border border-brand-soft p-4">
                            <p class="font-semibold text-brand-dark">{{ $activite->title }}</p>
                            @if ($activite->date)
                                <p class="text-xs text-gray-500">{{ $activite->date->format('d/m/Y') }}</p>
                            @endif
                            @if ($activite->video_url || $activite->getFirstMediaUrl('video'))
                                <details class="mt-2">
                                    <summary class="cursor-pointer text-sm font-medium text-brand-primary">▶ Voir la vidéo</summary>
                                    @include('partials.video-player', ['videoUrl' => $activite->video_url, 'videoFileUrl' => $activite->getFirstMediaUrl('video')])
                                </details>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($completedActivities->isNotEmpty())
            <div class="mt-10 border-t border-brand-soft pt-8">
                <h2 class="text-xl font-semibold text-brand-dark">Activités menées</h2>
                <ul class="mt-4 space-y-3">
                    @foreach ($completedActivities as $activite)
                        <li class="rounded-2xl border border-brand-soft p-4">
                            <p class="font-semibold text-brand-dark">{{ $activite->title }}</p>
                            @if ($activite->date)
                                <p class="text-xs text-gray-500">{{ $activite->date->format('d/m/Y') }}</p>
                            @endif
                            @if ($activite->video_url || $activite->getFirstMediaUrl('video'))
                                <details class="mt-2">
                                    <summary class="cursor-pointer text-sm font-medium text-brand-primary">▶ Voir la vidéo</summary>
                                    @include('partials.video-player', ['videoUrl' => $activite->video_url, 'videoFileUrl' => $activite->getFirstMediaUrl('video')])
                                </details>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
```

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=CenterVideoTest`
Expected: PASS (3 tests)

- [ ] **Step 5: Commit**

```bash
git add resources/views/centers/show.blade.php tests/Feature/Public/CenterVideoTest.php
git commit -m "feat: video du centre et lien Voir la video pour les activites sur la fiche centre"
```

---

### Task 5: Badge vidéo dans la Galerie publique

**Files:**
- Modify: `resources/views/gallery/index.blade.php`
- Test: `tests/Feature/Public/GalleryVideoTest.php`

**Interfaces:**
- Consumes: partial `partials/video-player` (Task 3), colonne `video_url`/collection `video` sur `Center` (Task 1).

- [ ] **Step 1: Write the failing test**

```php
<?php

namespace Tests\Feature\Public;

use App\Models\Center;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GalleryVideoTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_galerie_affiche_le_badge_video_pour_le_centre_actif(): void
    {
        $centre = Center::factory()->create(['name' => 'Foyer Espérance', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ']);

        $this->get('/galerie?filtre='.$centre->slug)
            ->assertOk()
            ->assertSee('▶', false)
            ->assertSee('https://www.youtube.com/embed/dQw4w9WgXcQ', false);
    }

    public function test_la_galerie_n_affiche_pas_de_badge_sans_video(): void
    {
        $centre = Center::factory()->create(['name' => 'Foyer Espérance', 'video_url' => null]);

        $response = $this->get('/galerie?filtre='.$centre->slug);

        $response->assertOk();
        $this->assertStringNotContainsString('<iframe', $response->getContent());
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=GalleryVideoTest`
Expected: FAIL (aucun badge/lecteur vidéo dans la galerie).

- [ ] **Step 3: Modify `resources/views/gallery/index.blade.php`**

Remplacer :
```blade
        @else
            <div class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-4">
                @forelse ($media as $item)
                    <div class="group overflow-hidden rounded-2xl shadow-sm ring-1 ring-brand-soft transition hover:shadow-lg">
                        <img src="{{ $item->getUrl() }}" alt="{{ $activeCenter?->name }}" class="h-40 w-full object-cover transition group-hover:scale-105">
                    </div>
                @empty
                    <p class="text-gray-600">Aucune photo pour ce centre pour le moment.</p>
                @endforelse
            </div>
        @endif
```
par :
```blade
        @else
            <div class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-4">
                @forelse ($media as $item)
                    <div class="group overflow-hidden rounded-2xl shadow-sm ring-1 ring-brand-soft transition hover:shadow-lg">
                        <img src="{{ $item->getUrl() }}" alt="{{ $activeCenter?->name }}" class="h-40 w-full object-cover transition group-hover:scale-105">
                    </div>
                @empty
                    <p class="text-gray-600">Aucune photo pour ce centre pour le moment.</p>
                @endforelse

                @if ($activeCenter && ($activeCenter->video_url || $activeCenter->getFirstMediaUrl('video')))
                    <details class="group overflow-hidden rounded-2xl shadow-sm ring-1 ring-brand-soft transition hover:shadow-lg [&_summary::-webkit-details-marker]:hidden">
                        <summary class="flex h-40 w-full cursor-pointer list-none items-center justify-center bg-brand-dark text-3xl text-white">
                            <span aria-hidden="true">▶</span>
                        </summary>
                        <div class="p-3">
                            @include('partials.video-player', ['videoUrl' => $activeCenter->video_url, 'videoFileUrl' => $activeCenter->getFirstMediaUrl('video')])
                        </div>
                    </details>
                @endif
            </div>
        @endif
```

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=GalleryVideoTest`
Expected: PASS (2 tests)

- [ ] **Step 5: Run the full test suite**

Run: `php artisan test`
Expected: PASS (tous les tests, y compris ceux des phases précédentes — le flake documenté de `VolunteerStatusNotificationTest` peut échouer indépendamment, voir note dans ce fichier)

- [ ] **Step 6: Commit**

```bash
git add resources/views/gallery/index.blade.php tests/Feature/Public/GalleryVideoTest.php
git commit -m "feat: badge video sur la vignette du centre actif dans la galerie"
```
