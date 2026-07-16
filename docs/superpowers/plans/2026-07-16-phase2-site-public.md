# Phase 2 — Site public Exister — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build the public-facing website (visitors) for the NGO Exister, consuming the models and business logic already built in Phase 1 (`Project`, `Post`, `Event`, `Center`, `Activity`, `TeamMember`, `Testimonial`, `Partner`, `DonorGalleryImage`, `Page`, `Setting`, `ContactMessage`) with zero changes to the Filament admin.

**Architecture:** Classic Laravel controllers + Blade views (no Livewire on the public side). Tailwind CSS v4 (already installed) themed with the existing brand palette. A shared public layout (header/footer) reads branding and contact info from `Setting::current()`. The filtered gallery page uses a plain query-string parameter, no JS framework.

**Tech Stack:** Laravel 12, Blade, Tailwind CSS v4 (`@theme` CSS-first config, already present in `resources/css/app.css`), Vite, PHPUnit/Pest-style Laravel feature tests (this repo uses PHPUnit `TestCase` classes, per existing `tests/Feature/*`).

## Global Constraints

- Spec reference: `docs/superpowers/specs/2026-07-16-phase2-site-public-design.md`.
- Only published content is shown publicly: `Project::published()`, `Post::published()` (both already exist as model scopes), and `->where('is_published', true)` for `Testimonial`, `Partner`, `TeamMember`, `DonorGalleryImage` (these four have an `is_published` boolean column, default `true`, but no scope method — filter inline). `Center` has no `is_published` column — always shown.
- Money is never a float in application logic: `Project::collectedAmount()` already returns a `bcadd`-computed string; format it for display with `number_format((float) ..., 0, ',', ' ')` only at the presentation layer (same pattern as `app/Filament/Widgets/ExisterStatsWidget.php` and `app/Filament/Resources/Projects/Tables/ProjectsTable.php`).
- French UI strings throughout (labels, headings, empty states).
- Epilogue font: declared as a CSS font-stack preference only (`'Epilogue', ui-sans-serif, system-ui, sans-serif, ...`) — **no font files are bundled**; visitors without Epilogue installed see the system sans-serif fallback. This was an explicit decision (no reliable way to fetch the binary font files in this environment).
- Brand colors (from `docs/charte-graphique.md`): primary `#4064c2`, dark `#032e42`, soft background `#dce3f5`, accent `#ffd600`.
- Commit messages: French, `feat:`/`test:`/`chore:` prefix, ending with `Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>` — **use two separate `-m` flags** (`git commit -m "subject" -m "Co-Authored-By: ..."`), not a heredoc: heredocs have repeatedly and silently dropped the trailer in this environment this session.
- Dependent tooling: `node`/`npm` are installed (`node -v` → v25.6.1, `npm -v` → 11.9.0). `public/build` is gitignored; it must exist locally (`npm run build`) for `@vite(...)` to resolve in tests and in the browser — this is a one-time local step, not something to commit.
- Every new controller action gets a feature test asserting `assertOk()` plus real content assertions (actual titles/labels from seeded/factory data) — no mocks, matching the discipline already used in `tests/Feature/AdminResourcesTest.php` and `tests/Feature/MediaTest.php`.
- Out of scope for this plan (later phases per the 6-phase roadmap): real payment processing, volunteer application workflow, i18n, SEO/schema.org, accessibility audit, RGPD, production data migration.

---

### Task 1: Front-end foundation — Tailwind theme, public layout, header/footer

**Files:**
- Modify: `resources/css/app.css`
- Create: `resources/views/layouts/public.blade.php`
- Create: `resources/views/partials/header.blade.php`
- Create: `resources/views/partials/footer.blade.php`
- Modify: `routes/web.php`
- Delete: `resources/views/welcome.blade.php`
- Test: `tests/Feature/Public/LayoutTest.php`

**Interfaces:**
- Consumes: `App\Models\Setting::current()` (already exists, returns a `Setting` with `site_name`, `tagline`, `contact_email`, `contact_phone`, `address`, `facebook_url`, `whatsapp_number`, and media collections `logo`/`favicon`/`loader`).
- Produces: `layouts.public` Blade layout accepting a `$title` slot/section and a `@yield('content')`/`{{ $slot }}` region. Every later task's views `extend('layouts.public')`. Main nav order: Accueil, Projets, Actualités, Événements, Orphelinats, Galerie, À propos, Contact, plus a "Faire un don" call-to-action button.

- [ ] **Step 1: Install npm dependencies and build assets**

```bash
npm install
npm run build
```

Expected: `public/build/manifest.json` now exists (`ls public/build` shows a `manifest.json` and `assets/` directory).

- [ ] **Step 2: Add brand theme to Tailwind config**

Replace the contents of `resources/css/app.css` with:

```css
@import 'tailwindcss';

@source '../../vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php';
@source '../../storage/framework/views/*.php';
@source '../**/*.blade.php';
@source '../**/*.js';

@theme {
    --font-sans: 'Epilogue', ui-sans-serif, system-ui, sans-serif, 'Apple Color Emoji', 'Segoe UI Emoji',
        'Segoe UI Symbol', 'Noto Color Emoji';
    --color-brand-primary: #4064c2;
    --color-brand-dark: #032e42;
    --color-brand-soft: #dce3f5;
    --color-brand-accent: #ffd600;
}
```

- [ ] **Step 3: Write the failing test**

Create `tests/Feature/Public/LayoutTest.php`:

```php
<?php

namespace Tests\Feature\Public;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_page_d_accueil_affiche_le_nom_du_site_et_la_navigation(): void
    {
        Setting::current()->update(['site_name' => 'Exister Test']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Exister Test')
            ->assertSee('Projets')
            ->assertSee('Actualités')
            ->assertSee('Événements')
            ->assertSee('Orphelinats')
            ->assertSee('Galerie')
            ->assertSee('À propos')
            ->assertSee('Contact')
            ->assertSee('Faire un don');
    }

    public function test_le_pied_de_page_affiche_les_coordonnees(): void
    {
        Setting::current()->update([
            'contact_email' => 'contact@exister-test.org',
            'contact_phone' => '+237 600 000 000',
        ]);

        $this->get('/')
            ->assertSee('contact@exister-test.org')
            ->assertSee('+237 600 000 000');
    }
}
```

- [ ] **Step 4: Run test to verify it fails**

Run: `php artisan test --filter=LayoutTest`
Expected: FAIL — route `/` still returns the default Laravel welcome view, none of the brand/nav strings are present.

- [ ] **Step 5: Write the layout, header, and footer**

Create `resources/views/partials/header.blade.php`:

```blade
@php
    $setting = \App\Models\Setting::current();
    $logoUrl = $setting->getFirstMediaUrl('logo') ?: asset('images/brand/logo4.png');
@endphp
<header class="bg-white shadow-sm">
    <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4">
        <a href="{{ route('home') }}" class="flex items-center gap-3">
            <img src="{{ $logoUrl }}" alt="{{ $setting->site_name }}" class="h-10 w-auto">
            <span class="text-lg font-semibold text-brand-dark">{{ $setting->site_name }}</span>
        </a>
        <nav class="hidden items-center gap-6 text-sm font-medium text-brand-dark md:flex">
            <a href="{{ route('home') }}" class="hover:text-brand-primary">Accueil</a>
            <a href="{{ route('projects.index') }}" class="hover:text-brand-primary">Projets</a>
            <a href="{{ route('posts.index') }}" class="hover:text-brand-primary">Actualités</a>
            <a href="{{ route('events.index') }}" class="hover:text-brand-primary">Événements</a>
            <a href="{{ route('centers.index') }}" class="hover:text-brand-primary">Orphelinats</a>
            <a href="{{ route('gallery.index') }}" class="hover:text-brand-primary">Galerie</a>
            <a href="{{ route('about') }}" class="hover:text-brand-primary">À propos</a>
            <a href="{{ route('contact.show') }}" class="hover:text-brand-primary">Contact</a>
        </nav>
        <a
            href="{{ route('donate') }}"
            class="rounded-full bg-brand-primary px-5 py-2 text-sm font-semibold text-white hover:bg-brand-dark"
        >
            Faire un don
        </a>
    </div>
</header>
```

Create `resources/views/partials/footer.blade.php`:

```blade
@php
    $setting = \App\Models\Setting::current();
@endphp
<footer class="bg-brand-dark text-white">
    <div class="mx-auto grid max-w-6xl gap-8 px-4 py-12 md:grid-cols-3">
        <div>
            <p class="text-lg font-semibold">{{ $setting->site_name }}</p>
            @if ($setting->tagline)
                <p class="mt-2 text-sm text-white/80">{{ $setting->tagline }}</p>
            @endif
        </div>
        <div class="text-sm text-white/80">
            <p class="font-semibold text-white">Contact</p>
            @if ($setting->contact_email)
                <p class="mt-2">{{ $setting->contact_email }}</p>
            @endif
            @if ($setting->contact_phone)
                <p>{{ $setting->contact_phone }}</p>
            @endif
            @if ($setting->address)
                <p>{{ $setting->address }}</p>
            @endif
        </div>
        <div class="text-sm text-white/80">
            <p class="font-semibold text-white">Liens rapides</p>
            <ul class="mt-2 space-y-1">
                <li><a href="{{ route('projects.index') }}" class="hover:text-white">Projets</a></li>
                <li><a href="{{ route('volunteer') }}" class="hover:text-white">Devenir bénévole</a></li>
                @if ($setting->facebook_url)
                    <li><a href="{{ $setting->facebook_url }}" class="hover:text-white" target="_blank" rel="noopener">Facebook</a></li>
                @endif
            </ul>
        </div>
    </div>
    <div class="border-t border-white/10 py-4 text-center text-xs text-white/60">
        &copy; {{ now()->year }} {{ $setting->site_name }}. Tous droits réservés.
    </div>
</footer>
```

Create `resources/views/layouts/public.blade.php`:

```blade
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? \App\Models\Setting::current()->site_name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white font-sans text-brand-dark antialiased">
    @include('partials.header')

    <main>
        {{ $slot ?? '' }}
        @yield('content')
    </main>

    @include('partials.footer')
</body>
</html>
```

- [ ] **Step 6: Add a minimal home route so the layout is reachable**

Modify `routes/web.php` — replace its entire contents:

```php
<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('layouts.public');
})->name('home');
```

(This placeholder is replaced by the real `HomeController` in Task 2 — its only job here is to prove the layout renders.)

- [ ] **Step 7: Delete the default welcome view**

```bash
rm resources/views/welcome.blade.php
```

- [ ] **Step 8: Run test to verify it passes**

Run: `php artisan test --filter=LayoutTest`
Expected: at this point it still FAILS — the header/footer reference route names (`projects.index`, `posts.index`, etc.) that don't exist yet, so Blade throws `RouteNotFoundException`. **Define all named routes as placeholders now** so the header/footer never break during incremental development. Modify `routes/web.php` to:

```php
<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('layouts.public');
})->name('home');

Route::get('/projets', fn () => view('layouts.public'))->name('projects.index');
Route::get('/actualites', fn () => view('layouts.public'))->name('posts.index');
Route::get('/evenements', fn () => view('layouts.public'))->name('events.index');
Route::get('/orphelinats', fn () => view('layouts.public'))->name('centers.index');
Route::get('/galerie', fn () => view('layouts.public'))->name('gallery.index');
Route::get('/a-propos', fn () => view('layouts.public'))->name('about');
Route::get('/contact', fn () => view('layouts.public'))->name('contact.show');
Route::get('/faire-un-don', fn () => view('layouts.public'))->name('donate');
Route::get('/devenir-benevole', fn () => view('layouts.public'))->name('volunteer');
```

These placeholder closures are replaced one at a time by later tasks (each later task modifies `routes/web.php` to point its route at a real controller action instead of the closure).

- [ ] **Step 9: Run test again to verify it now passes**

Run: `php artisan test --filter=LayoutTest`
Expected: PASS (2 tests).

- [ ] **Step 10: Commit**

```bash
git add resources/css/app.css resources/views/layouts resources/views/partials routes/web.php tests/Feature/Public/LayoutTest.php
git rm resources/views/welcome.blade.php
git commit -m "feat: layout public, theme Tailwind et routes nommees" -m "Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>"
```

---

### Task 2: Statistiques partagées + page d'accueil

**Files:**
- Create: `app/Support/OrganizationStats.php`
- Modify: `app/Filament/Widgets/ExisterStatsWidget.php`
- Create: `app/Http/Controllers/HomeController.php`
- Create: `resources/views/home.blade.php`
- Create: `resources/views/components/project-card.blade.php`
- Create: `resources/views/components/post-card.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Public/HomeTest.php`

**Interfaces:**
- Consumes: `App\Models\Project` (`scopePublished`, `status` cast to `App\Enums\ProjectStatus`, `collectedAmount(): string`, `goal_amount`, `currency`, `getFirstMediaUrl('featured')`), `App\Models\Post` (`scopePublished`, `is_pinned`, `published_at`), `App\Models\Testimonial`/`App\Models\Partner`/`App\Models\TeamMember` (`is_published` column, `TeamMember.is_leadership`), `App\Models\Page` (`slug`, `body`), `App\Models\Center`, `App\Models\Donation` (`App\Enums\DonationStatus::Successful`), `App\Models\Volunteer` (`App\Enums\VolunteerStatus::Approved`).
- Produces: `App\Support\OrganizationStats::compute(): array` returning `['funds_raised' => float, 'ongoing_projects' => int, 'centers' => int, 'residents' => int, 'approved_volunteers' => int]` — consumed by both the admin widget and the public homepage. `HomeController@index` bound to `GET /` as `home`.

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Public/HomeTest.php`:

```php
<?php

namespace Tests\Feature\Public;

use App\Enums\DonationStatus;
use App\Enums\PostType;
use App\Enums\ProjectStatus;
use App\Models\Donation;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Post;
use App\Models\Project;
use App\Models\TeamMember;
use App\Models\Testimonial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_l_accueil_affiche_les_projets_en_cours_les_plus_recents(): void
    {
        Page::create(['slug' => 'a-propos', 'title' => 'À propos', 'body' => '<p>Notre mission est de soutenir les orphelinats.</p><p>Deuxième paragraphe.</p>']);

        $projet = Project::factory()->create([
            'title' => 'Réhabilitation des dortoirs',
            'status' => ProjectStatus::Ongoing,
            'goal_amount' => 10000,
            'is_published' => true,
        ]);
        Donation::factory()->for($projet)->create(['amount' => 4000, 'status' => DonationStatus::Successful]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Réhabilitation des dortoirs')
            ->assertSee('Notre mission est de soutenir les orphelinats.', false);
    }

    public function test_l_accueil_affiche_les_dernieres_actualites_publiees(): void
    {
        Page::create(['slug' => 'a-propos', 'title' => 'À propos', 'body' => '<p>Mission.</p>']);
        Post::factory()->create([
            'title' => 'Distribution de vivres à Yaoundé',
            'type' => PostType::News,
            'published_at' => now()->subDay(),
        ]);

        $this->get('/')->assertSee('Distribution de vivres à Yaoundé');
    }

    public function test_l_accueil_affiche_temoignages_partenaires_et_responsables(): void
    {
        Page::create(['slug' => 'a-propos', 'title' => 'À propos', 'body' => '<p>Mission.</p>']);
        Testimonial::factory()->create(['author_name' => 'Jeanne Bénéficiaire', 'is_published' => true]);
        Partner::factory()->create(['name' => 'Fondation Partenaire', 'is_published' => true]);
        TeamMember::factory()->create(['name' => 'Biloa Ludovic', 'is_leadership' => true, 'is_published' => true]);

        $this->get('/')
            ->assertSee('Jeanne Bénéficiaire')
            ->assertSee('Fondation Partenaire')
            ->assertSee('Biloa Ludovic');
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=HomeTest`
Expected: FAIL — `/` currently just renders the bare layout with no content.

- [ ] **Step 3: Extract the shared stats service**

Create `app/Support/OrganizationStats.php`:

```php
<?php

namespace App\Support;

use App\Enums\DonationStatus;
use App\Enums\ProjectStatus;
use App\Enums\VolunteerStatus;
use App\Models\Center;
use App\Models\Donation;
use App\Models\Project;
use App\Models\Volunteer;

final class OrganizationStats
{
    /**
     * @return array{funds_raised: float, ongoing_projects: int, centers: int, residents: int, approved_volunteers: int}
     */
    public static function compute(): array
    {
        $fondsCollectes = bcadd(
            (string) Donation::query()->where('status', DonationStatus::Successful)->sum('amount'),
            '0',
            2
        );

        return [
            'funds_raised' => (float) $fondsCollectes,
            'ongoing_projects' => Project::query()->where('status', ProjectStatus::Ongoing)->count(),
            'centers' => Center::query()->count(),
            'residents' => (int) Center::query()->sum('residents_count'),
            'approved_volunteers' => Volunteer::query()->where('status', VolunteerStatus::Approved)->count(),
        ];
    }
}
```

- [ ] **Step 4: Refactor the admin widget to use the shared service**

Modify `app/Filament/Widgets/ExisterStatsWidget.php` — replace its entire contents:

```php
<?php

namespace App\Filament\Widgets;

use App\Support\OrganizationStats;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ExisterStatsWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        $stats = OrganizationStats::compute();

        return [
            Stat::make('Fonds collectés', number_format($stats['funds_raised'], 0, ',', ' ').' XAF')
                ->icon(Heroicon::OutlinedBanknotes)
                ->color('success'),
            Stat::make('Projets en cours', $stats['ongoing_projects'])
                ->icon(Heroicon::OutlinedBriefcase)
                ->color('primary'),
            Stat::make('Orphelinats accompagnés', $stats['centers'])
                ->icon(Heroicon::OutlinedHome)
                ->color('warning'),
            Stat::make('Résidents accompagnés', $stats['residents'])
                ->icon(Heroicon::OutlinedUserGroup)
                ->color('info'),
            Stat::make('Bénévoles actifs', $stats['approved_volunteers'])
                ->icon(Heroicon::OutlinedHandRaised)
                ->color('success'),
        ];
    }
}
```

Run the existing admin dashboard test to confirm this refactor is safe: `php artisan test --filter=test_le_tableau_de_bord_affiche_le_nom_et_les_statistiques_exister` → PASS (same labels, same data source, only the computation moved).

- [ ] **Step 5: Write the HomeController**

Create `app/Http/Controllers/HomeController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Partner;
use App\Models\Post;
use App\Models\Project;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Support\OrganizationStats;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $about = Page::where('slug', 'a-propos')->first();
        $missionExcerpt = $about ? $this->firstParagraph($about->body) : '';

        return view('home', [
            'stats' => OrganizationStats::compute(),
            'missionExcerpt' => $missionExcerpt,
            'featuredProjects' => Project::published()
                ->where('status', \App\Enums\ProjectStatus::Ongoing)
                ->latest('updated_at')
                ->limit(3)
                ->get(),
            'latestPosts' => Post::published()->latest('published_at')->limit(3)->get(),
            'testimonials' => Testimonial::where('is_published', true)->latest()->limit(3)->get(),
            'partners' => Partner::where('is_published', true)->get(),
            'leadership' => TeamMember::where('is_leadership', true)->where('is_published', true)->get(),
        ]);
    }

    private function firstParagraph(?string $html): string
    {
        if (blank($html)) {
            return '';
        }

        if (preg_match('/<p[^>]*>(.*?)<\/p>/s', $html, $matches) === 1) {
            return trim(strip_tags($matches[1]));
        }

        return trim(strip_tags($html));
    }
}
```

- [ ] **Step 6: Write the reusable card components**

Create `resources/views/components/project-card.blade.php`:

```blade
@props(['project'])

<div class="rounded-xl border border-brand-soft bg-white p-4 shadow-sm">
    @if ($project->getFirstMediaUrl('featured'))
        <img src="{{ $project->getFirstMediaUrl('featured') }}" alt="{{ $project->title }}" class="mb-3 h-40 w-full rounded-lg object-cover">
    @endif
    <h3 class="text-lg font-semibold text-brand-dark">{{ $project->title }}</h3>
    <p class="mt-1 text-sm text-gray-600">{{ $project->subtitle }}</p>
    @if ($project->goal_amount)
        @php
            $pourcentage = min(100, (int) round(((float) $project->collectedAmount() / (float) $project->goal_amount) * 100));
        @endphp
        <div class="mt-3">
            <div class="h-2 w-full rounded-full bg-brand-soft">
                <div class="h-2 rounded-full bg-brand-primary" style="width: {{ $pourcentage }}%"></div>
            </div>
            <p class="mt-1 text-xs text-gray-500">{{ $pourcentage }} % de l'objectif atteint</p>
        </div>
    @endif
    <a href="{{ route('projects.show', $project->slug) }}" class="mt-3 inline-block text-sm font-semibold text-brand-primary hover:underline">
        En savoir plus
    </a>
</div>
```

Create `resources/views/components/post-card.blade.php`:

```blade
@props(['post'])

<div class="rounded-xl border border-brand-soft bg-white p-4 shadow-sm">
    @if ($post->getFirstMediaUrl('featured'))
        <img src="{{ $post->getFirstMediaUrl('featured') }}" alt="{{ $post->title }}" class="mb-3 h-40 w-full rounded-lg object-cover">
    @endif
    <h3 class="text-lg font-semibold text-brand-dark">{{ $post->title }}</h3>
    <p class="mt-1 text-sm text-gray-600">{{ $post->excerpt }}</p>
    <a href="{{ route('posts.show', $post->slug) }}" class="mt-3 inline-block text-sm font-semibold text-brand-primary hover:underline">
        Lire la suite
    </a>
</div>
```

- [ ] **Step 7: Write the home view**

Create `resources/views/home.blade.php`:

```blade
@extends('layouts.public')

@section('content')
    <section class="bg-brand-soft py-16">
        <div class="mx-auto max-w-4xl px-4 text-center">
            <h1 class="text-3xl font-bold text-brand-dark md:text-5xl">
                Ensemble, offrons un avenir meilleur aux enfants orphelins
            </h1>
            <p class="mt-4 text-lg text-brand-dark/80">{{ $missionExcerpt }}</p>
            <div class="mt-8 flex justify-center gap-4">
                <a href="{{ route('donate') }}" class="rounded-full bg-brand-primary px-6 py-3 font-semibold text-white hover:bg-brand-dark">
                    Faire un don
                </a>
                <a href="{{ route('volunteer') }}" class="rounded-full border border-brand-primary px-6 py-3 font-semibold text-brand-primary hover:bg-white">
                    Devenir bénévole
                </a>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-12">
        <div class="grid grid-cols-2 gap-6 text-center md:grid-cols-5">
            <div>
                <p class="text-2xl font-bold text-brand-primary">{{ number_format($stats['funds_raised'], 0, ',', ' ') }} XAF</p>
                <p class="text-sm text-gray-600">Fonds collectés</p>
            </div>
            <div>
                <p class="text-2xl font-bold text-brand-primary">{{ $stats['ongoing_projects'] }}</p>
                <p class="text-sm text-gray-600">Projets en cours</p>
            </div>
            <div>
                <p class="text-2xl font-bold text-brand-primary">{{ $stats['centers'] }}</p>
                <p class="text-sm text-gray-600">Orphelinats accompagnés</p>
            </div>
            <div>
                <p class="text-2xl font-bold text-brand-primary">{{ $stats['residents'] }}</p>
                <p class="text-sm text-gray-600">Résidents accompagnés</p>
            </div>
            <div>
                <p class="text-2xl font-bold text-brand-primary">{{ $stats['approved_volunteers'] }}</p>
                <p class="text-sm text-gray-600">Bénévoles actifs</p>
            </div>
        </div>
    </section>

    @if ($featuredProjects->isNotEmpty())
        <section class="mx-auto max-w-6xl px-4 py-12">
            <h2 class="text-2xl font-bold text-brand-dark">Projets en cours</h2>
            <div class="mt-6 grid gap-6 md:grid-cols-3">
                @foreach ($featuredProjects as $project)
                    <x-project-card :project="$project" />
                @endforeach
            </div>
        </section>
    @endif

    @if ($latestPosts->isNotEmpty())
        <section class="mx-auto max-w-6xl px-4 py-12">
            <h2 class="text-2xl font-bold text-brand-dark">Actualités récentes</h2>
            <div class="mt-6 grid gap-6 md:grid-cols-3">
                @foreach ($latestPosts as $post)
                    <x-post-card :post="$post" />
                @endforeach
            </div>
        </section>
    @endif

    @if ($leadership->isNotEmpty())
        <section class="mx-auto max-w-6xl px-4 py-12">
            <h2 class="text-2xl font-bold text-brand-dark">Notre équipe dirigeante</h2>
            <div class="mt-6 grid gap-6 md:grid-cols-4">
                @foreach ($leadership as $membre)
                    <div class="text-center">
                        @if ($membre->getFirstMediaUrl('photo'))
                            <img src="{{ $membre->getFirstMediaUrl('photo') }}" alt="{{ $membre->name }}" class="mx-auto h-24 w-24 rounded-full object-cover">
                        @endif
                        <p class="mt-2 font-semibold text-brand-dark">{{ $membre->name }}</p>
                        <p class="text-sm text-gray-600">{{ $membre->role_title }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if ($testimonials->isNotEmpty())
        <section class="bg-brand-soft py-12">
            <div class="mx-auto max-w-6xl px-4">
                <h2 class="text-2xl font-bold text-brand-dark">Témoignages</h2>
                <div class="mt-6 grid gap-6 md:grid-cols-3">
                    @foreach ($testimonials as $temoignage)
                        <blockquote class="rounded-xl bg-white p-4 shadow-sm">
                            <p class="text-sm italic text-gray-700">« {{ $temoignage->quote }} »</p>
                            <p class="mt-3 font-semibold text-brand-dark">{{ $temoignage->author_name }}</p>
                        </blockquote>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($partners->isNotEmpty())
        <section class="mx-auto max-w-6xl px-4 py-12">
            <h2 class="text-2xl font-bold text-brand-dark">Nos partenaires</h2>
            <div class="mt-6 flex flex-wrap items-center gap-8">
                @foreach ($partners as $partenaire)
                    <div class="text-center">
                        @if ($partenaire->getFirstMediaUrl('logo'))
                            <img src="{{ $partenaire->getFirstMediaUrl('logo') }}" alt="{{ $partenaire->name }}" class="h-12 w-auto">
                        @else
                            <p class="font-semibold text-brand-dark">{{ $partenaire->name }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif
@endsection
```

- [ ] **Step 8: Wire the real route**

Modify `routes/web.php` — replace the `home` route:

```php
Route::get('/', [App\Http\Controllers\HomeController::class, 'index'])->name('home');
```

(Leave the other placeholder routes untouched for now.)

- [ ] **Step 9: Run tests to verify they pass**

Run: `php artisan test --filter=HomeTest`
Expected: PASS (3 tests).

Run the full suite to confirm the widget refactor didn't break anything: `php artisan test`
Expected: all pre-existing tests still PASS, plus the new ones.

- [ ] **Step 10: Commit**

```bash
git add app/Support app/Filament/Widgets/ExisterStatsWidget.php app/Http/Controllers/HomeController.php resources/views/home.blade.php resources/views/components routes/web.php tests/Feature/Public/HomeTest.php
git commit -m "feat: page d accueil avec statistiques partagees" -m "Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>"
```

---

### Task 3: À propos, Contact, pages d'attente (dons/bénévolat)

**Files:**
- Create: `app/Http/Controllers/PageController.php`
- Create: `resources/views/pages/about.blade.php`
- Create: `resources/views/pages/contact.blade.php`
- Create: `resources/views/pages/coming-soon.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Public/PageTest.php`

**Interfaces:**
- Consumes: `App\Models\Page` (`slug`, `title`, `body`, `getFirstMediaUrl('hero')`), `App\Models\TeamMember` (`is_leadership`, `is_published`, ordered leadership-first), `App\Models\ContactMessage` (`name`, `email`, `phone`, `subject`, `message` — all from the existing migration), `App\Models\Setting::current()`.
- Produces: named routes `about`, `contact.show`, `contact.store`, `donate`, `volunteer` bound to `PageController@about`, `@contactShow`, `@contactStore`, `@donate`, `@volunteer`.

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Public/PageTest.php`:

```php
<?php

namespace Tests\Feature\Public;

use App\Models\ContactMessage;
use App\Models\Page;
use App\Models\TeamMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_page_a_propos_affiche_le_texte_et_l_equipe(): void
    {
        Page::create([
            'slug' => 'a-propos',
            'title' => 'À propos',
            'body' => '<p>EXISTER a été créé pour soutenir les orphelinats.</p>',
        ]);
        TeamMember::factory()->create(['name' => 'Biloa Ludovic', 'role_title' => 'Fondateur', 'is_leadership' => true, 'is_published' => true]);
        TeamMember::factory()->create(['name' => 'Hanga Jean Francois', 'role_title' => 'IT Coordinator', 'is_leadership' => false, 'is_published' => true]);

        $response = $this->get('/a-propos');

        $response->assertOk()
            ->assertSee('EXISTER a été créé pour soutenir les orphelinats.', false)
            ->assertSee('Biloa Ludovic')
            ->assertSee('Hanga Jean Francois');

        $bilanPosition = strpos($response->getContent(), 'Biloa Ludovic');
        $hangaPosition = strpos($response->getContent(), 'Hanga Jean Francois');
        $this->assertLessThan($hangaPosition, $bilanPosition, 'les responsables doivent apparaître avant le reste de l\'équipe');
    }

    public function test_le_formulaire_de_contact_cree_un_message(): void
    {
        $this->get('/contact')->assertOk()->assertSee('Contact');

        $this->post('/contact', [
            'name' => 'Marie Curie',
            'email' => 'marie@example.com',
            'phone' => '+237600000000',
            'subject' => 'Question sur un don',
            'message' => 'Bonjour, je souhaite faire un don.',
        ])->assertRedirect('/contact');

        $this->assertDatabaseHas('contact_messages', [
            'name' => 'Marie Curie',
            'email' => 'marie@example.com',
            'subject' => 'Question sur un don',
        ]);
    }

    public function test_le_formulaire_de_contact_valide_les_champs_requis(): void
    {
        $this->post('/contact', [])->assertSessionHasErrors(['name', 'email', 'message']);
    }

    public function test_les_pages_don_et_benevolat_affichent_les_coordonnees(): void
    {
        \App\Models\Setting::current()->update(['contact_email' => 'don@exister-test.org']);

        $this->get('/faire-un-don')->assertOk()->assertSee('don@exister-test.org');
        $this->get('/devenir-benevole')->assertOk()->assertSee('don@exister-test.org');
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=PageTest`
Expected: FAIL — routes currently return the bare layout closure from Task 1.

- [ ] **Step 3: Write the controller**

Create `app/Http/Controllers/PageController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\Page;
use App\Models\Setting;
use App\Models\TeamMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function about(): View
    {
        $page = Page::where('slug', 'a-propos')->firstOrFail();

        $team = TeamMember::where('is_published', true)
            ->orderByDesc('is_leadership')
            ->orderBy('name')
            ->get();

        return view('pages.about', [
            'page' => $page,
            'team' => $team,
        ]);
    }

    public function contactShow(): View
    {
        return view('pages.contact');
    }

    public function contactStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string'],
        ]);

        ContactMessage::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'subject' => $data['subject'] ?? 'contact',
            'message' => $data['message'],
        ]);

        return redirect()->route('contact.show')->with('status', 'Votre message a bien été envoyé, nous vous répondrons rapidement.');
    }

    public function donate(): View
    {
        return view('pages.coming-soon', [
            'title' => 'Faire un don',
            'heading' => 'Le paiement en ligne arrive bientôt',
            'message' => "En attendant la mise en ligne du paiement par mobile money et carte bancaire, vous pouvez nous contacter directement pour faire un don.",
        ]);
    }

    public function volunteer(): View
    {
        return view('pages.coming-soon', [
            'title' => 'Devenir bénévole',
            'heading' => 'Les candidatures en ligne arrivent bientôt',
            'message' => "En attendant l'ouverture du formulaire de candidature, contactez-nous directement pour rejoindre l'équipe de bénévoles.",
        ]);
    }
}
```

- [ ] **Step 4: Write the views**

Create `resources/views/pages/about.blade.php`:

```blade
@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-4xl px-4 py-12">
        <h1 class="text-3xl font-bold text-brand-dark">{{ $page->title }}</h1>
        @if ($page->getFirstMediaUrl('hero'))
            <img src="{{ $page->getFirstMediaUrl('hero') }}" alt="{{ $page->title }}" class="mt-6 w-full rounded-xl object-cover">
        @endif
        <div class="prose prose-brand mt-6 max-w-none">
            {!! $page->body !!}
        </div>
    </section>

    @if ($team->isNotEmpty())
        <section class="bg-brand-soft py-12">
            <div class="mx-auto max-w-6xl px-4">
                <h2 class="text-2xl font-bold text-brand-dark">Notre équipe</h2>
                <div class="mt-6 grid gap-6 md:grid-cols-4">
                    @foreach ($team as $membre)
                        <div class="rounded-xl bg-white p-4 text-center shadow-sm">
                            @if ($membre->getFirstMediaUrl('photo'))
                                <img src="{{ $membre->getFirstMediaUrl('photo') }}" alt="{{ $membre->name }}" class="mx-auto h-24 w-24 rounded-full object-cover">
                            @endif
                            <p class="mt-2 font-semibold text-brand-dark">{{ $membre->name }}</p>
                            <p class="text-sm text-gray-600">{{ $membre->role_title }}</p>
                            @if ($membre->is_leadership)
                                <span class="mt-1 inline-block rounded-full bg-brand-accent/30 px-2 py-0.5 text-xs font-semibold text-brand-dark">Responsable</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
```

Create `resources/views/pages/contact.blade.php`:

```blade
@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-2xl px-4 py-12">
        <h1 class="text-3xl font-bold text-brand-dark">Contact</h1>

        @if (session('status'))
            <div class="mt-4 rounded-lg bg-green-50 p-4 text-sm text-green-700">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('contact.store') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-brand-dark">Nom</label>
                <input type="text" name="name" value="{{ old('name') }}" class="mt-1 w-full rounded-lg border-gray-300">
                @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-brand-dark">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" class="mt-1 w-full rounded-lg border-gray-300">
                @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-brand-dark">Téléphone</label>
                <input type="text" name="phone" value="{{ old('phone') }}" class="mt-1 w-full rounded-lg border-gray-300">
            </div>
            <div>
                <label class="block text-sm font-medium text-brand-dark">Sujet</label>
                <input type="text" name="subject" value="{{ old('subject') }}" class="mt-1 w-full rounded-lg border-gray-300">
            </div>
            <div>
                <label class="block text-sm font-medium text-brand-dark">Message</label>
                <textarea name="message" rows="5" class="mt-1 w-full rounded-lg border-gray-300">{{ old('message') }}</textarea>
                @error('message') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="rounded-full bg-brand-primary px-6 py-3 font-semibold text-white hover:bg-brand-dark">
                Envoyer
            </button>
        </form>
    </section>
@endsection
```

Create `resources/views/pages/coming-soon.blade.php`:

```blade
@extends('layouts.public')

@section('content')
    @php $setting = \App\Models\Setting::current(); @endphp
    <section class="mx-auto max-w-2xl px-4 py-16 text-center">
        <h1 class="text-3xl font-bold text-brand-dark">{{ $heading }}</h1>
        <p class="mt-4 text-gray-600">{{ $message }}</p>
        <div class="mt-8 rounded-xl bg-brand-soft p-6 text-left">
            <p class="font-semibold text-brand-dark">Contactez-nous directement :</p>
            @if ($setting->contact_email)
                <p class="mt-2">{{ $setting->contact_email }}</p>
            @endif
            @if ($setting->contact_phone)
                <p>{{ $setting->contact_phone }}</p>
            @endif
        </div>
    </section>
@endsection
```

- [ ] **Step 5: Wire the routes**

Modify `routes/web.php` — replace the placeholder `about`, `contact.show`, `donate`, `volunteer` lines and add `contact.store`:

```php
Route::get('/a-propos', [App\Http\Controllers\PageController::class, 'about'])->name('about');
Route::get('/contact', [App\Http\Controllers\PageController::class, 'contactShow'])->name('contact.show');
Route::post('/contact', [App\Http\Controllers\PageController::class, 'contactStore'])->name('contact.store');
Route::get('/faire-un-don', [App\Http\Controllers\PageController::class, 'donate'])->name('donate');
Route::get('/devenir-benevole', [App\Http\Controllers\PageController::class, 'volunteer'])->name('volunteer');
```

- [ ] **Step 6: Run tests to verify they pass**

Run: `php artisan test --filter=PageTest`
Expected: PASS (4 tests).

- [ ] **Step 7: Commit**

```bash
git add app/Http/Controllers/PageController.php resources/views/pages routes/web.php tests/Feature/Public/PageTest.php
git commit -m "feat: pages a propos, contact et pages d attente dons/benevolat" -m "Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>"
```

---

### Task 4: Projets (liste + détail)

**Files:**
- Create: `app/Http/Controllers/ProjectController.php`
- Create: `resources/views/projects/index.blade.php`
- Create: `resources/views/projects/show.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Public/ProjectPublicTest.php`

**Interfaces:**
- Consumes: `App\Models\Project` (`scopePublished`, `status`, `collectedAmount()`, `centers()`, `updates()`, `getFirstMediaUrl('featured')`, `getMedia('gallery')`), `x-project-card` component (Task 2).
- Produces: `projects.index` (`GET /projets`), `projects.show` (`GET /projets/{project:slug}`).

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Public/ProjectPublicTest.php`:

```php
<?php

namespace Tests\Feature\Public;

use App\Enums\ProjectStatus;
use App\Models\Center;
use App\Models\Project;
use App\Models\ProjectUpdate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectPublicTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_liste_des_projets_affiche_les_projets_publies(): void
    {
        Project::factory()->create(['title' => 'Autonomie en eau', 'is_published' => true]);
        Project::factory()->create(['title' => 'Projet non publié', 'is_published' => false]);

        $response = $this->get('/projets');

        $response->assertOk()
            ->assertSee('Autonomie en eau')
            ->assertDontSee('Projet non publié');
    }

    public function test_la_fiche_projet_affiche_le_detail_les_centres_et_les_mises_a_jour(): void
    {
        $projet = Project::factory()->create([
            'title' => 'Réhabilitation des toilettes',
            'status' => ProjectStatus::Ongoing,
            'is_published' => true,
        ]);
        $centre = Center::factory()->create(['name' => 'Foyer Espérance']);
        $projet->centers()->attach($centre);
        ProjectUpdate::factory()->for($projet)->create(['title' => 'Livraison des matériaux']);

        $this->get('/projets/'.$projet->slug)
            ->assertOk()
            ->assertSee('Réhabilitation des toilettes')
            ->assertSee('Foyer Espérance')
            ->assertSee('Livraison des matériaux');
    }

    public function test_un_projet_non_publie_renvoie_404(): void
    {
        $projet = Project::factory()->create(['is_published' => false]);

        $this->get('/projets/'.$projet->slug)->assertNotFound();
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=ProjectPublicTest`
Expected: FAIL — routes still return the bare layout closure.

- [ ] **Step 3: Write the controller**

Create `app/Http/Controllers/ProjectController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(): View
    {
        return view('projects.index', [
            'projects' => Project::published()->latest('updated_at')->paginate(12),
        ]);
    }

    public function show(Project $project): View
    {
        abort_unless($project->is_published, 404);

        $project->load(['centers', 'updates' => fn ($query) => $query->latest('published_at')]);

        return view('projects.show', ['project' => $project]);
    }
}
```

- [ ] **Step 4: Write the views**

Create `resources/views/projects/index.blade.php`:

```blade
@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-6xl px-4 py-12">
        <h1 class="text-3xl font-bold text-brand-dark">Nos projets</h1>
        <div class="mt-6 grid gap-6 md:grid-cols-3">
            @forelse ($projects as $project)
                <x-project-card :project="$project" />
            @empty
                <p class="text-gray-600">Aucun projet publié pour le moment.</p>
            @endforelse
        </div>
        <div class="mt-8">
            {{ $projects->links() }}
        </div>
    </section>
@endsection
```

Create `resources/views/projects/show.blade.php`:

```blade
@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-4xl px-4 py-12">
        <h1 class="text-3xl font-bold text-brand-dark">{{ $project->title }}</h1>
        <p class="mt-2 text-lg text-gray-600">{{ $project->subtitle }}</p>

        @if ($project->getFirstMediaUrl('featured'))
            <img src="{{ $project->getFirstMediaUrl('featured') }}" alt="{{ $project->title }}" class="mt-6 w-full rounded-xl object-cover">
        @endif

        @if ($project->goal_amount)
            @php
                $pourcentage = min(100, (int) round(((float) $project->collectedAmount() / (float) $project->goal_amount) * 100));
            @endphp
            <div class="mt-6 rounded-xl bg-brand-soft p-4">
                <div class="h-3 w-full rounded-full bg-white">
                    <div class="h-3 rounded-full bg-brand-primary" style="width: {{ $pourcentage }}%"></div>
                </div>
                <p class="mt-2 text-sm text-brand-dark">
                    {{ number_format((float) $project->collectedAmount(), 0, ',', ' ') }} {{ $project->currency }}
                    collectés sur {{ number_format((float) $project->goal_amount, 0, ',', ' ') }} {{ $project->currency }}
                    ({{ $pourcentage }} %)
                </p>
            </div>
        @endif

        <div class="prose prose-brand mt-6 max-w-none">
            {!! $project->description !!}
        </div>

        @if ($project->getMedia('gallery')->isNotEmpty())
            <div class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-3">
                @foreach ($project->getMedia('gallery') as $media)
                    <img src="{{ $media->getUrl() }}" alt="{{ $project->title }}" class="h-40 w-full rounded-lg object-cover">
                @endforeach
            </div>
        @endif

        @if ($project->centers->isNotEmpty())
            <div class="mt-8">
                <h2 class="text-xl font-semibold text-brand-dark">Orphelinats concernés</h2>
                <ul class="mt-3 flex flex-wrap gap-2">
                    @foreach ($project->centers as $centre)
                        <li>
                            <a href="{{ route('centers.show', $centre->slug) }}" class="rounded-full bg-brand-soft px-4 py-1 text-sm text-brand-dark hover:bg-brand-primary hover:text-white">
                                {{ $centre->name }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($project->updates->isNotEmpty())
            <div class="mt-8">
                <h2 class="text-xl font-semibold text-brand-dark">Mises à jour</h2>
                <div class="mt-3 space-y-4">
                    @foreach ($project->updates as $update)
                        <div class="rounded-xl border border-brand-soft p-4">
                            <p class="font-semibold text-brand-dark">{{ $update->title }}</p>
                            @if ($update->published_at)
                                <p class="text-xs text-gray-500">{{ $update->published_at->format('d/m/Y') }}</p>
                            @endif
                            <div class="prose prose-sm mt-2 max-w-none">{!! $update->body !!}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </section>
@endsection
```

- [ ] **Step 5: Wire the routes**

Modify `routes/web.php` — replace the placeholder `projects.index` line and add the detail route (route model binding on `slug`, matching every other slugged model in this app):

```php
Route::get('/projets', [App\Http\Controllers\ProjectController::class, 'index'])->name('projects.index');
Route::get('/projets/{project:slug}', [App\Http\Controllers\ProjectController::class, 'show'])->name('projects.show');
```

- [ ] **Step 6: Run tests to verify they pass**

Run: `php artisan test --filter=ProjectPublicTest`
Expected: PASS (3 tests).

- [ ] **Step 7: Commit**

```bash
git add app/Http/Controllers/ProjectController.php resources/views/projects routes/web.php tests/Feature/Public/ProjectPublicTest.php
git commit -m "feat: pages publiques projets liste et detail" -m "Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>"
```

---

### Task 5: Actualités & annonces (liste + détail)

**Files:**
- Create: `app/Http/Controllers/PostController.php`
- Create: `resources/views/posts/index.blade.php`
- Create: `resources/views/posts/show.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Public/PostPublicTest.php`

**Interfaces:**
- Consumes: `App\Models\Post` (`scopePublished`, `is_pinned`, `type` cast to `App\Enums\PostType`, `getFirstMediaUrl('featured')`, `getMedia('gallery')`), `x-post-card` component (Task 2).
- Produces: `posts.index` (`GET /actualites`), `posts.show` (`GET /actualites/{post:slug}`).

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Public/PostPublicTest.php`:

```php
<?php

namespace Tests\Feature\Public;

use App\Enums\PostType;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostPublicTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_liste_des_actualites_affiche_les_epingles_en_premier(): void
    {
        Post::factory()->create(['title' => 'Article normal', 'published_at' => now()->subDays(2), 'is_pinned' => false]);
        Post::factory()->create(['title' => 'Annonce épinglée', 'published_at' => now()->subDays(5), 'is_pinned' => true]);

        $response = $this->get('/actualites');

        $response->assertOk();
        $content = $response->getContent();
        $this->assertLessThan(
            strpos($content, 'Article normal'),
            strpos($content, 'Annonce épinglée')
        );
    }

    public function test_la_liste_n_affiche_pas_les_articles_non_publies(): void
    {
        Post::factory()->create(['title' => 'Brouillon', 'published_at' => null]);

        $this->get('/actualites')->assertDontSee('Brouillon');
    }

    public function test_la_fiche_article_affiche_le_contenu(): void
    {
        $article = Post::factory()->create([
            'title' => 'Distribution de vivres',
            'body' => '<p>Contenu détaillé de la distribution.</p>',
            'type' => PostType::News,
        ]);

        $this->get('/actualites/'.$article->slug)
            ->assertOk()
            ->assertSee('Distribution de vivres')
            ->assertSee('Contenu détaillé de la distribution.', false);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=PostPublicTest`
Expected: FAIL.

- [ ] **Step 3: Write the controller**

Create `app/Http/Controllers/PostController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\View\View;

class PostController extends Controller
{
    public function index(): View
    {
        return view('posts.index', [
            'posts' => Post::published()
                ->orderByDesc('is_pinned')
                ->orderByDesc('published_at')
                ->paginate(12),
        ]);
    }

    public function show(Post $post): View
    {
        abort_unless($post->published_at !== null && $post->published_at->isPast(), 404);

        return view('posts.show', ['post' => $post]);
    }
}
```

- [ ] **Step 4: Write the views**

Create `resources/views/posts/index.blade.php`:

```blade
@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-6xl px-4 py-12">
        <h1 class="text-3xl font-bold text-brand-dark">Actualités & annonces</h1>
        <div class="mt-6 grid gap-6 md:grid-cols-3">
            @forelse ($posts as $post)
                <x-post-card :post="$post" />
            @empty
                <p class="text-gray-600">Aucune actualité publiée pour le moment.</p>
            @endforelse
        </div>
        <div class="mt-8">
            {{ $posts->links() }}
        </div>
    </section>
@endsection
```

Create `resources/views/posts/show.blade.php`:

```blade
@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-3xl px-4 py-12">
        <h1 class="text-3xl font-bold text-brand-dark">{{ $post->title }}</h1>
        @if ($post->published_at)
            <p class="mt-2 text-sm text-gray-500">{{ $post->published_at->format('d/m/Y') }}</p>
        @endif

        @if ($post->getFirstMediaUrl('featured'))
            <img src="{{ $post->getFirstMediaUrl('featured') }}" alt="{{ $post->title }}" class="mt-6 w-full rounded-xl object-cover">
        @endif

        <div class="prose prose-brand mt-6 max-w-none">
            {!! $post->body !!}
        </div>

        @if ($post->getMedia('gallery')->isNotEmpty())
            <div class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-3">
                @foreach ($post->getMedia('gallery') as $media)
                    <img src="{{ $media->getUrl() }}" alt="{{ $post->title }}" class="h-40 w-full rounded-lg object-cover">
                @endforeach
            </div>
        @endif
    </section>
@endsection
```

- [ ] **Step 5: Wire the routes**

Modify `routes/web.php` — replace the placeholder `posts.index` line and add the detail route:

```php
Route::get('/actualites', [App\Http\Controllers\PostController::class, 'index'])->name('posts.index');
Route::get('/actualites/{post:slug}', [App\Http\Controllers\PostController::class, 'show'])->name('posts.show');
```

- [ ] **Step 6: Run tests to verify they pass**

Run: `php artisan test --filter=PostPublicTest`
Expected: PASS (3 tests).

- [ ] **Step 7: Commit**

```bash
git add app/Http/Controllers/PostController.php resources/views/posts routes/web.php tests/Feature/Public/PostPublicTest.php
git commit -m "feat: pages publiques actualites liste et detail" -m "Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>"
```

---

### Task 6: Événements (liste + détail)

**Files:**
- Create: `app/Http/Controllers/EventController.php`
- Create: `resources/views/events/index.blade.php`
- Create: `resources/views/events/show.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Public/EventPublicTest.php`

**Interfaces:**
- Consumes: `App\Models\Event` (`starts_at`, `ends_at`, `status` accessor returning `'upcoming'|'ongoing'|'past'`, `getFirstMediaUrl('featured')`, `project()`).
- Produces: `events.index` (`GET /evenements`), `events.show` (`GET /evenements/{event:slug}`).

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Public/EventPublicTest.php`:

```php
<?php

namespace Tests\Feature\Public;

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventPublicTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_liste_des_evenements_regroupe_par_statut(): void
    {
        Event::factory()->create([
            'title' => 'Collecte à venir',
            'starts_at' => now()->addWeek(),
            'ends_at' => now()->addWeek()->addHours(3),
        ]);
        Event::factory()->create([
            'title' => 'Collecte passée',
            'starts_at' => now()->subWeeks(2),
            'ends_at' => now()->subWeeks(2)->addHours(3),
        ]);

        $this->get('/evenements')
            ->assertOk()
            ->assertSee('Collecte à venir')
            ->assertSee('Collecte passée')
            ->assertSee('À venir')
            ->assertSee('Passés');
    }

    public function test_la_fiche_evenement_affiche_le_detail(): void
    {
        $evenement = Event::factory()->create([
            'title' => 'Journée portes ouvertes',
            'description' => 'Venez découvrir nos actions.',
            'location' => 'Yaoundé',
        ]);

        $this->get('/evenements/'.$evenement->slug)
            ->assertOk()
            ->assertSee('Journée portes ouvertes')
            ->assertSee('Yaoundé');
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=EventPublicTest`
Expected: FAIL.

- [ ] **Step 3: Write the controller**

Create `app/Http/Controllers/EventController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(): View
    {
        $events = Event::orderBy('starts_at')->get();

        return view('events.index', [
            'upcoming' => $events->filter(fn (Event $event) => in_array($event->status, ['upcoming', 'ongoing'], true)),
            'past' => $events->filter(fn (Event $event) => $event->status === 'past')->sortByDesc('starts_at'),
        ]);
    }

    public function show(Event $event): View
    {
        return view('events.show', ['event' => $event]);
    }
}
```

- [ ] **Step 4: Write the views**

Create `resources/views/events/index.blade.php`:

```blade
@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-6xl px-4 py-12">
        <h1 class="text-3xl font-bold text-brand-dark">Événements</h1>

        <h2 class="mt-8 text-xl font-semibold text-brand-dark">À venir</h2>
        <div class="mt-4 grid gap-6 md:grid-cols-3">
            @forelse ($upcoming as $event)
                <a href="{{ route('events.show', $event->slug) }}" class="rounded-xl border border-brand-soft bg-white p-4 shadow-sm hover:shadow-md">
                    <p class="font-semibold text-brand-dark">{{ $event->title }}</p>
                    <p class="mt-1 text-sm text-gray-600">{{ $event->starts_at->format('d/m/Y H:i') }}</p>
                    <p class="text-sm text-gray-600">{{ $event->location }}</p>
                </a>
            @empty
                <p class="text-gray-600">Aucun événement à venir pour le moment.</p>
            @endforelse
        </div>

        <h2 class="mt-12 text-xl font-semibold text-brand-dark">Passés</h2>
        <div class="mt-4 grid gap-6 md:grid-cols-3">
            @forelse ($past as $event)
                <a href="{{ route('events.show', $event->slug) }}" class="rounded-xl border border-brand-soft bg-white p-4 shadow-sm hover:shadow-md">
                    <p class="font-semibold text-brand-dark">{{ $event->title }}</p>
                    <p class="mt-1 text-sm text-gray-600">{{ $event->starts_at->format('d/m/Y') }}</p>
                </a>
            @empty
                <p class="text-gray-600">Aucun événement passé.</p>
            @endforelse
        </div>
    </section>
@endsection
```

Create `resources/views/events/show.blade.php`:

```blade
@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-3xl px-4 py-12">
        <h1 class="text-3xl font-bold text-brand-dark">{{ $event->title }}</h1>
        <p class="mt-2 text-sm text-gray-500">
            {{ $event->starts_at->format('d/m/Y H:i') }}
            @if ($event->ends_at) — {{ $event->ends_at->format('d/m/Y H:i') }} @endif
        </p>
        @if ($event->location)
            <p class="text-sm text-gray-500">{{ $event->location }}</p>
        @endif

        @if ($event->getFirstMediaUrl('featured'))
            <img src="{{ $event->getFirstMediaUrl('featured') }}" alt="{{ $event->title }}" class="mt-6 w-full rounded-xl object-cover">
        @endif

        <div class="prose prose-brand mt-6 max-w-none">
            {!! $event->description !!}
        </div>
    </section>
@endsection
```

- [ ] **Step 5: Wire the routes**

Modify `routes/web.php` — replace the placeholder `events.index` line and add the detail route:

```php
Route::get('/evenements', [App\Http\Controllers\EventController::class, 'index'])->name('events.index');
Route::get('/evenements/{event:slug}', [App\Http\Controllers\EventController::class, 'show'])->name('events.show');
```

- [ ] **Step 6: Run tests to verify they pass**

Run: `php artisan test --filter=EventPublicTest`
Expected: PASS (2 tests).

- [ ] **Step 7: Commit**

```bash
git add app/Http/Controllers/EventController.php resources/views/events routes/web.php tests/Feature/Public/EventPublicTest.php
git commit -m "feat: pages publiques evenements liste et detail" -m "Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>"
```

---

### Task 7: Orphelinats (liste + fiche centre)

**Files:**
- Create: `app/Http/Controllers/CenterController.php`
- Create: `resources/views/centers/index.blade.php`
- Create: `resources/views/centers/show.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Public/CenterPublicTest.php`

**Interfaces:**
- Consumes: `App\Models\Center` (`name`, `city`, `residents_count`, `getFirstMediaUrl('gallery')`, `getMedia('gallery')`, `projects()`, `activities()`), `App\Models\Activity` (`status` cast to `App\Enums\ActivityStatus`, `date`, `title`, `description`).
- Produces: `centers.index` (`GET /orphelinats`), `centers.show` (`GET /orphelinats/{center:slug}`).

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Public/CenterPublicTest.php`:

```php
<?php

namespace Tests\Feature\Public;

use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\Center;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CenterPublicTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_liste_des_orphelinats_affiche_nom_ville_et_effectif(): void
    {
        Center::factory()->create(['name' => 'Foyer Espérance', 'city' => 'Yaoundé', 'residents_count' => 35]);

        $this->get('/orphelinats')
            ->assertOk()
            ->assertSee('Foyer Espérance')
            ->assertSee('Yaoundé')
            ->assertSee('35');
    }

    public function test_la_fiche_centre_affiche_projets_et_activites(): void
    {
        $centre = Center::factory()->create(['name' => 'Orphelinat Saint-Vincent']);
        $projet = Project::factory()->create(['title' => 'Autonomie en électricité']);
        $centre->projects()->attach($projet);
        Activity::factory()->for($centre)->create(['title' => 'Distribution de vivres', 'status' => ActivityStatus::Completed]);
        Activity::factory()->for($centre)->create(['title' => 'Rénovation prévue', 'status' => ActivityStatus::Planned]);

        $this->get('/orphelinats/'.$centre->slug)
            ->assertOk()
            ->assertSee('Orphelinat Saint-Vincent')
            ->assertSee('Autonomie en électricité')
            ->assertSee('Distribution de vivres')
            ->assertSee('Rénovation prévue');
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=CenterPublicTest`
Expected: FAIL.

- [ ] **Step 3: Write the controller**

Create `app/Http/Controllers/CenterController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Enums\ActivityStatus;
use App\Models\Center;
use Illuminate\View\View;

class CenterController extends Controller
{
    public function index(): View
    {
        return view('centers.index', [
            'centers' => Center::orderBy('name')->get(),
        ]);
    }

    public function show(Center $center): View
    {
        $center->load(['projects', 'activities' => fn ($query) => $query->orderByDesc('date')]);

        return view('centers.show', [
            'center' => $center,
            'plannedActivities' => $center->activities->where('status', ActivityStatus::Planned),
            'completedActivities' => $center->activities->where('status', ActivityStatus::Completed),
        ]);
    }
}
```

- [ ] **Step 4: Write the views**

Create `resources/views/centers/index.blade.php`:

```blade
@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-6xl px-4 py-12">
        <h1 class="text-3xl font-bold text-brand-dark">Nos orphelinats</h1>
        <div class="mt-6 grid gap-6 md:grid-cols-3">
            @forelse ($centers as $centre)
                <a href="{{ route('centers.show', $centre->slug) }}" class="rounded-xl border border-brand-soft bg-white p-4 shadow-sm hover:shadow-md">
                    @if ($centre->getFirstMediaUrl('gallery'))
                        <img src="{{ $centre->getFirstMediaUrl('gallery') }}" alt="{{ $centre->name }}" class="mb-3 h-40 w-full rounded-lg object-cover">
                    @endif
                    <p class="font-semibold text-brand-dark">{{ $centre->name }}</p>
                    <p class="text-sm text-gray-600">{{ $centre->city }}</p>
                    @if ($centre->residents_count)
                        <p class="mt-2 text-sm text-brand-primary">{{ $centre->residents_count }} résidents accompagnés</p>
                    @endif
                </a>
            @empty
                <p class="text-gray-600">Aucun orphelinat référencé pour le moment.</p>
            @endforelse
        </div>
    </section>
@endsection
```

Create `resources/views/centers/show.blade.php`:

```blade
@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-4xl px-4 py-12">
        <h1 class="text-3xl font-bold text-brand-dark">{{ $center->name }}</h1>
        <p class="mt-2 text-gray-600">{{ $center->city }}</p>
        @if ($center->residents_count)
            <p class="mt-1 font-semibold text-brand-primary">{{ $center->residents_count }} résidents accompagnés</p>
        @endif

        <div class="prose prose-brand mt-6 max-w-none">
            {!! $center->description !!}
        </div>

        @if ($center->getMedia('gallery')->isNotEmpty())
            <div class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-3">
                @foreach ($center->getMedia('gallery') as $media)
                    <img src="{{ $media->getUrl() }}" alt="{{ $center->name }}" class="h-40 w-full rounded-lg object-cover">
                @endforeach
            </div>
        @endif

        @if ($center->projects->isNotEmpty())
            <div class="mt-8">
                <h2 class="text-xl font-semibold text-brand-dark">Projets menés sur ce centre</h2>
                <ul class="mt-3 flex flex-wrap gap-2">
                    @foreach ($center->projects as $projet)
                        <li>
                            <a href="{{ route('projects.show', $projet->slug) }}" class="rounded-full bg-brand-soft px-4 py-1 text-sm text-brand-dark hover:bg-brand-primary hover:text-white">
                                {{ $projet->title }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($plannedActivities->isNotEmpty())
            <div class="mt-8">
                <h2 class="text-xl font-semibold text-brand-dark">Activités à mener</h2>
                <ul class="mt-3 space-y-2">
                    @foreach ($plannedActivities as $activite)
                        <li class="rounded-xl border border-brand-soft p-3">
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
            <div class="mt-8">
                <h2 class="text-xl font-semibold text-brand-dark">Activités menées</h2>
                <ul class="mt-3 space-y-2">
                    @foreach ($completedActivities as $activite)
                        <li class="rounded-xl border border-brand-soft p-3">
                            <p class="font-semibold text-brand-dark">{{ $activite->title }}</p>
                            @if ($activite->date)
                                <p class="text-xs text-gray-500">{{ $activite->date->format('d/m/Y') }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </section>
@endsection
```

- [ ] **Step 5: Wire the routes**

Modify `routes/web.php` — replace the placeholder `centers.index` line and add the detail route:

```php
Route::get('/orphelinats', [App\Http\Controllers\CenterController::class, 'index'])->name('centers.index');
Route::get('/orphelinats/{center:slug}', [App\Http\Controllers\CenterController::class, 'show'])->name('centers.show');
```

- [ ] **Step 6: Run tests to verify they pass**

Run: `php artisan test --filter=CenterPublicTest`
Expected: PASS (2 tests).

- [ ] **Step 7: Commit**

```bash
git add app/Http/Controllers/CenterController.php resources/views/centers routes/web.php tests/Feature/Public/CenterPublicTest.php
git commit -m "feat: pages publiques orphelinats liste et fiche centre" -m "Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>"
```

---

### Task 8: Galerie filtrée (centres + donateurs)

**Files:**
- Create: `app/Http/Controllers/GalleryController.php`
- Create: `resources/views/gallery/index.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Public/GalleryTest.php`

**Interfaces:**
- Consumes: `App\Models\Center` (`getMedia('gallery')`), `App\Models\DonorGalleryImage` (`is_published`, `getFirstMediaUrl('image')`, `caption`).
- Produces: `gallery.index` (`GET /galerie`, optional `?filtre=<center-slug>|donateurs` query parameter).

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Public/GalleryTest.php`:

```php
<?php

namespace Tests\Feature\Public;

use App\Models\Center;
use App\Models\DonorGalleryImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GalleryTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): string
    {
        return __DIR__.'/../../fixtures/test-image.jpg';
    }

    public function test_la_galerie_liste_les_filtres_disponibles(): void
    {
        Center::factory()->create(['name' => 'Foyer Espérance']);

        $this->get('/galerie')
            ->assertOk()
            ->assertSee('Foyer Espérance')
            ->assertSee('Galerie des donateurs');
    }

    public function test_le_filtre_centre_affiche_ses_photos(): void
    {
        $centre = Center::factory()->create(['name' => 'Foyer Espérance']);
        $centre->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('gallery');

        $response = $this->get('/galerie?filtre='.$centre->slug);

        $response->assertOk()->assertSee('Foyer Espérance');
        $this->assertStringContainsString($centre->getFirstMediaUrl('gallery'), $response->getContent());
    }

    public function test_le_filtre_donateurs_affiche_la_galerie_donateurs(): void
    {
        $photo = DonorGalleryImage::factory()->create(['caption' => 'Merci à nos donateurs', 'is_published' => true]);
        $photo->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('image');

        $this->get('/galerie?filtre=donateurs')
            ->assertOk()
            ->assertSee('Merci à nos donateurs');
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=GalleryTest`
Expected: FAIL.

- [ ] **Step 3: Write the controller**

Create `app/Http/Controllers/GalleryController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Center;
use App\Models\DonorGalleryImage;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function index(Request $request): View
    {
        $centers = Center::orderBy('name')->get();
        $filtre = $request->query('filtre');

        $activeCenter = $filtre && $filtre !== 'donateurs'
            ? $centers->firstWhere('slug', $filtre)
            : null;

        $media = new Collection();
        $donorImages = new Collection();

        if ($filtre === 'donateurs') {
            $donorImages = DonorGalleryImage::where('is_published', true)->get();
        } elseif ($activeCenter) {
            $media = $activeCenter->getMedia('gallery');
        } elseif ($centers->isNotEmpty()) {
            $activeCenter = $centers->first();
            $media = $activeCenter->getMedia('gallery');
        }

        return view('gallery.index', [
            'centers' => $centers,
            'activeCenter' => $activeCenter,
            'filtre' => $filtre,
            'media' => $media,
            'donorImages' => $donorImages,
        ]);
    }
}
```

- [ ] **Step 4: Write the view**

Create `resources/views/gallery/index.blade.php`:

```blade
@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-6xl px-4 py-12">
        <h1 class="text-3xl font-bold text-brand-dark">Galerie photos</h1>

        <div class="mt-6 flex flex-wrap gap-2">
            @foreach ($centers as $centre)
                <a
                    href="{{ route('gallery.index', ['filtre' => $centre->slug]) }}"
                    class="rounded-full px-4 py-1 text-sm {{ $activeCenter && $activeCenter->is($centre) ? 'bg-brand-primary text-white' : 'bg-brand-soft text-brand-dark' }}"
                >
                    {{ $centre->name }}
                </a>
            @endforeach
            <a
                href="{{ route('gallery.index', ['filtre' => 'donateurs']) }}"
                class="rounded-full px-4 py-1 text-sm {{ $filtre === 'donateurs' ? 'bg-brand-primary text-white' : 'bg-brand-soft text-brand-dark' }}"
            >
                Galerie des donateurs
            </a>
        </div>

        @if ($filtre === 'donateurs')
            <div class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-4">
                @forelse ($donorImages as $photo)
                    <figure>
                        <img src="{{ $photo->getFirstMediaUrl('image') }}" alt="{{ $photo->caption }}" class="h-40 w-full rounded-lg object-cover">
                        @if ($photo->caption)
                            <figcaption class="mt-1 text-xs text-gray-600">{{ $photo->caption }}</figcaption>
                        @endif
                    </figure>
                @empty
                    <p class="text-gray-600">Aucune photo dans la galerie des donateurs pour le moment.</p>
                @endforelse
            </div>
        @else
            <div class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-4">
                @forelse ($media as $item)
                    <img src="{{ $item->getUrl() }}" alt="{{ $activeCenter?->name }}" class="h-40 w-full rounded-lg object-cover">
                @empty
                    <p class="text-gray-600">Aucune photo pour ce centre pour le moment.</p>
                @endforelse
            </div>
        @endif
    </section>
@endsection
```

- [ ] **Step 5: Wire the route**

Modify `routes/web.php` — replace the placeholder `gallery.index` line:

```php
Route::get('/galerie', [App\Http\Controllers\GalleryController::class, 'index'])->name('gallery.index');
```

- [ ] **Step 6: Run tests to verify they pass**

Run: `php artisan test --filter=GalleryTest`
Expected: PASS (3 tests).

Run the full suite to confirm everything still works together: `php artisan test`
Expected: all tests PASS (Phase 1 + Phase 2).

- [ ] **Step 7: Commit**

```bash
git add app/Http/Controllers/GalleryController.php resources/views/gallery routes/web.php tests/Feature/Public/GalleryTest.php
git commit -m "feat: page galerie filtree centres et donateurs" -m "Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>"
```

---

## Auto-revue (faite à la rédaction)

- **Couverture** : les 10 pages/routes de la spec sont couvertes (Task 1 layout ; Task 2 accueil ; Task 3 à-propos/contact/dons-attente/bénévolat-attente ; Task 4 projets ; Task 5 actualités ; Task 6 événements ; Task 7 orphelinats ; Task 8 galerie). Décision Epilogue (police système, pas de fichier) actée dans les Contraintes globales suite à un échange avec l'utilisateur pendant la rédaction du plan.
- **Placeholders** : aucun — chaque étape contient le code exact.
- **Cohérence des types** : `OrganizationStats::compute()` a la même forme de tableau partout où il est consommé (widget admin, `HomeController`) ; les noms de routes (`projects.show`, `centers.show`, etc.) sont identiques entre le layout (Task 1), les vues qui les référencent, et les définitions dans `routes/web.php`.
- **Aléa connu** : Task 1 définit des routes placeholder pour tous les noms utilisés dans le layout, remplacées une à une par les tâches suivantes — sans cela, chaque tâche intermédiaire casserait le rendu du header/footer sur toutes les pages déjà construites.
