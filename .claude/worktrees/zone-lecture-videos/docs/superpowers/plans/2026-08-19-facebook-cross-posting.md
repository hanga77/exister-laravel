# Publication croisée Facebook des activités — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Permettre à un admin de publier manuellement une `Activity` sur la page Facebook de l'association depuis Filament, via l'API Graph de Meta.

**Architecture:** Un service `FacebookGraphService` isolé (même style que `PayPalGateway`/`CamPayGateway`) encapsule les appels à l'API Graph ; une action Filament sur `ActivitiesTable` l'invoque et persiste le résultat sur deux nouvelles colonnes de `activities`.

**Tech Stack:** Laravel 12, Filament 4, PHPUnit, `Illuminate\Support\Facades\Http`.

**Spec:** `docs/superpowers/specs/2026-08-19-facebook-cross-posting-design.md`

## Global Constraints

- Tout le texte visible (libellés Filament, notifications) est en français.
- Tests PHPUnit (pas Pest), `RefreshDatabase`, base `Tests\TestCase`. Tests de service dans `tests/Feature/Services/`, tests d'action admin dans `tests/Feature/`.
- Namespaces Filament v4 : `Filament\Actions\Action`, `Filament\Notifications\Notification`.
- Identifiants Facebook (`FACEBOOK_PAGE_ID`, `FACEBOOK_PAGE_ACCESS_TOKEN`) en `.env`/`config/services.php`, pas de champ admin — même emplacement que CamPay/PayPal.
- Échec de publication : ne rien écrire en base, afficher une notification d'erreur, laisser le bouton visible pour réessayer.
- Succès : bouton disparaît (pas de republication), `facebook_post_id`/`facebook_published_at` enregistrés.

---

### Task 1: FacebookGraphService

**Files:**
- Create: `app/Services/Facebook/FacebookGraphService.php`
- Modify: `config/services.php`
- Modify: `.env.example`
- Test: `tests/Feature/Services/FacebookGraphServiceTest.php`

**Interfaces:**
- Produces: `App\Services\Facebook\FacebookGraphService::publishActivity(Activity $activity): string` (retourne l'ID du post Facebook créé, lève `RuntimeException` en cas d'échec). Task 2 consomme cette méthode via `app(FacebookGraphService::class)`.

- [ ] **Step 1: Write the failing test**

```php
<?php

namespace Tests\Feature\Services;

use App\Models\Activity;
use App\Services\Facebook\FacebookGraphService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class FacebookGraphServiceTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): string
    {
        return __DIR__.'/../../fixtures/test-image.jpg';
    }

    public function test_publishActivity_avec_photo_publie_sur_lendpoint_photos(): void
    {
        Http::fake([
            '*/photos' => Http::response(['post_id' => 'PAGE_123_456'], 200),
        ]);

        $activite = Activity::factory()->create([
            'title' => 'Distribution de vivres',
            'description' => 'Une belle journée.',
        ]);
        $activite->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('gallery');

        $postId = app(FacebookGraphService::class)->publishActivity($activite);

        $this->assertSame('PAGE_123_456', $postId);

        Http::assertSent(function ($request) use ($activite) {
            return str_contains($request->url(), '/photos')
                && $request['caption'] === "Distribution de vivres\n\nUne belle journée."
                && $request['url'] === $activite->getFirstMediaUrl('gallery');
        });
    }

    public function test_publishActivity_sans_photo_publie_sur_lendpoint_feed(): void
    {
        Http::fake([
            '*/feed' => Http::response(['id' => 'PAGE_123_789'], 200),
        ]);

        $activite = Activity::factory()->create([
            'title' => 'Réunion de préparation',
            'description' => 'Point avec l\'équipe locale.',
        ]);

        $postId = app(FacebookGraphService::class)->publishActivity($activite);

        $this->assertSame('PAGE_123_789', $postId);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/feed')
                && $request['message'] === "Réunion de préparation\n\nPoint avec l'équipe locale.";
        });
    }

    public function test_publishActivity_sans_description_n_ajoute_pas_de_saut_de_ligne(): void
    {
        Http::fake([
            '*/feed' => Http::response(['id' => 'PAGE_123_000'], 200),
        ]);

        $activite = Activity::factory()->create([
            'title' => 'Visite surprise',
            'description' => null,
        ]);

        app(FacebookGraphService::class)->publishActivity($activite);

        Http::assertSent(fn ($request) => $request['message'] === 'Visite surprise');
    }

    public function test_publishActivity_leve_une_exception_si_facebook_refuse(): void
    {
        Http::fake([
            '*/feed' => Http::response(['error' => ['message' => 'Invalid OAuth access token']], 401),
        ]);

        $activite = Activity::factory()->create(['description' => null]);

        $this->expectException(RuntimeException::class);

        app(FacebookGraphService::class)->publishActivity($activite);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=FacebookGraphServiceTest`
Expected: FAIL (la classe `FacebookGraphService` n'existe pas).

- [ ] **Step 3: Create `app/Services/Facebook/FacebookGraphService.php`**

```php
<?php

namespace App\Services\Facebook;

use App\Models\Activity;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FacebookGraphService
{
    private string $pageId;
    private string $accessToken;

    public function __construct(
        string $pageId = '',
        string $accessToken = '',
    ) {
        $this->pageId = $pageId ?: (string) config('services.facebook.page_id');
        $this->accessToken = $accessToken ?: (string) config('services.facebook.page_access_token');
    }

    public function publishActivity(Activity $activity): string
    {
        $message = $activity->description
            ? "{$activity->title}\n\n{$activity->description}"
            : $activity->title;

        $photoUrl = $activity->getFirstMediaUrl('gallery');

        if ($photoUrl) {
            $response = Http::asForm()->post("https://graph.facebook.com/v19.0/{$this->pageId}/photos", [
                'url' => $photoUrl,
                'caption' => $message,
                'access_token' => $this->accessToken,
            ]);

            if (! $response->successful()) {
                throw new RuntimeException('Publication Facebook (photo) a échoué: '.$response->body());
            }

            return (string) $response->json('post_id');
        }

        $response = Http::asForm()->post("https://graph.facebook.com/v19.0/{$this->pageId}/feed", [
            'message' => $message,
            'access_token' => $this->accessToken,
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('Publication Facebook a échoué: '.$response->body());
        }

        return (string) $response->json('id');
    }
}
```

- [ ] **Step 4: Modify `config/services.php`**

Ajouter, après le bloc `'paypal' => [...]` :

```php
    'facebook' => [
        'page_id' => env('FACEBOOK_PAGE_ID'),
        'page_access_token' => env('FACEBOOK_PAGE_ACCESS_TOKEN'),
    ],
```

- [ ] **Step 5: Modify `.env.example`**

Ajouter, après les lignes `PAYPAL_*` :

```
FACEBOOK_PAGE_ID=
FACEBOOK_PAGE_ACCESS_TOKEN=
```

- [ ] **Step 6: Run test to verify it passes**

Run: `php artisan test --filter=FacebookGraphServiceTest`
Expected: PASS (4 tests)

- [ ] **Step 7: Commit**

```bash
git add app/Services/Facebook/FacebookGraphService.php config/services.php .env.example tests/Feature/Services/FacebookGraphServiceTest.php
git commit -m "feat: service de publication sur la page Facebook via l API Graph"
```

---

### Task 2: Action Filament « Publier sur Facebook »

**Files:**
- Create: `database/migrations/2026_08_19_000001_add_facebook_columns_to_activities_table.php`
- Modify: `app/Models/Activity.php`
- Modify: `app/Filament/Resources/Activities/Tables/ActivitiesTable.php`
- Test: `tests/Feature/ActivityFacebookPublishTest.php`

**Interfaces:**
- Consumes: `App\Services\Facebook\FacebookGraphService::publishActivity(Activity $activity): string` (Task 1).

- [ ] **Step 1: Write the failing test**

```php
<?php

namespace Tests\Feature;

use App\Filament\Resources\Activities\Pages\ListActivities;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class ActivityFacebookPublishTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_publier_avec_succes_renseigne_facebook_post_id_et_facebook_published_at(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['id' => 'FB-POST-123'], 200),
        ]);

        $activite = Activity::factory()->create();

        Livewire::test(ListActivities::class)
            ->callTableAction('publishToFacebook', $activite);

        $activite->refresh();
        $this->assertSame('FB-POST-123', $activite->facebook_post_id);
        $this->assertNotNull($activite->facebook_published_at);
    }

    public function test_l_action_n_est_plus_visible_apres_publication(): void
    {
        $activite = Activity::factory()->create(['facebook_published_at' => now()]);

        Livewire::test(ListActivities::class)
            ->assertTableActionHidden('publishToFacebook', $activite);
    }

    public function test_un_echec_de_publication_ne_modifie_rien_et_laisse_le_bouton_visible(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['error' => ['message' => 'Invalid token']], 401),
        ]);

        $activite = Activity::factory()->create();

        Livewire::test(ListActivities::class)
            ->callTableAction('publishToFacebook', $activite);

        $activite->refresh();
        $this->assertNull($activite->facebook_post_id);
        $this->assertNull($activite->facebook_published_at);

        Livewire::test(ListActivities::class)
            ->assertTableActionVisible('publishToFacebook', $activite);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=ActivityFacebookPublishTest`
Expected: FAIL (l'action `publishToFacebook` n'existe pas, les colonnes n'existent pas).

- [ ] **Step 3: Create `database/migrations/2026_08_19_000001_add_facebook_columns_to_activities_table.php`**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->string('facebook_post_id')->nullable();
            $table->timestamp('facebook_published_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->dropColumn(['facebook_post_id', 'facebook_published_at']);
        });
    }
};
```

- [ ] **Step 4: Modify `app/Models/Activity.php`**

Remplacer la méthode `casts()` actuelle :

```php
    protected function casts(): array
    {
        return [
            'status' => ActivityStatus::class,
            'date' => 'date',
        ];
    }
```

par :

```php
    protected function casts(): array
    {
        return [
            'status' => ActivityStatus::class,
            'date' => 'date',
            'facebook_published_at' => 'datetime',
        ];
    }
```

- [ ] **Step 5: Modify `app/Filament/Resources/Activities/Tables/ActivitiesTable.php`**

Remplacer le contenu du fichier en entier par :

```php
<?php

namespace App\Filament\Resources\Activities\Tables;

use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Services\Facebook\FacebookGraphService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use RuntimeException;

class ActivitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('center.name')
                    ->label('Orphelinat / foyer')
                    ->searchable(),
                TextColumn::make('title')
                    ->label('Titre')
                    ->searchable(),
                TextColumn::make('status')
                    ->label('Statut')
                    ->formatStateUsing(fn (ActivityStatus $state) => $state->label())
                    ->badge()
                    ->color(fn (ActivityStatus $state) => match ($state) {
                        ActivityStatus::Planned => 'warning',
                        ActivityStatus::Completed => 'success',
                    }),
                TextColumn::make('date')
                    ->label('Date')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('facebook_published_at')
                    ->label('Publiée sur Facebook le')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Non publiée')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('publishToFacebook')
                    ->label('Publier sur Facebook')
                    ->visible(fn (Activity $record) => is_null($record->facebook_published_at))
                    ->requiresConfirmation()
                    ->action(function (Activity $record) {
                        try {
                            $postId = app(FacebookGraphService::class)->publishActivity($record);

                            $record->update([
                                'facebook_post_id' => $postId,
                                'facebook_published_at' => now(),
                            ]);

                            Notification::make()
                                ->title('Activité publiée sur Facebook')
                                ->success()
                                ->send();
                        } catch (RuntimeException $e) {
                            Notification::make()
                                ->title('Échec de la publication Facebook')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
```

- [ ] **Step 6: Run test to verify it passes**

Run: `php artisan test --filter=ActivityFacebookPublishTest`
Expected: PASS (3 tests)

- [ ] **Step 7: Run the full test suite**

Run: `php artisan test`
Expected: PASS (tous les tests, y compris ceux des phases précédentes)

- [ ] **Step 8: Commit**

```bash
git add database/migrations/2026_08_19_000001_add_facebook_columns_to_activities_table.php app/Models/Activity.php app/Filament/Resources/Activities/Tables/ActivitiesTable.php tests/Feature/ActivityFacebookPublishTest.php
git commit -m "feat: action admin pour publier une activite sur Facebook"
```
