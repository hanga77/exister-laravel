# Phase 5 — Candidature bénévole & newsletter — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Construire les deux flux publics manquants de la Phase 5 — candidature bénévole et newsletter en double opt-in — ainsi que l'envoi de campagnes newsletter depuis l'admin Filament.

**Architecture:** Contrôleurs publics fins (validation + création/redirection, pattern `ContactMessage`/`DonationController`), notifications email via des `Mailable` dédiés déclenchés par une classe `Action` (pattern `App\Actions\ConfirmPayment`), ressources Filament suivant exactement la structure `Resource/Schemas/Tables/Pages` déjà en place pour `Volunteer`/`NewsletterSubscriber`, et un `Job` en queue (`QUEUE_CONNECTION=database`) pour l'envoi de campagnes.

**Tech Stack:** Laravel 12, Filament 4, PHPUnit (pas Pest), Livewire testing helpers pour les ressources Filament, Tailwind v4.

**Spec:** `docs/superpowers/specs/2026-08-16-phase5-benevolat-newsletter-design.md`

## Global Constraints

- Tout le texte visible (vues publiques, emails, libellés Filament, messages flash) est en français.
- Tests PHPUnit (pas Pest), noms de méthodes de test en français snake_case (`test_...`), `use RefreshDatabase`, base `Tests\TestCase`. Tests HTTP publics dans `tests/Feature/Public/`, tests admin dans `tests/Feature/`.
- Namespaces Filament v4 : toutes les actions de table/page viennent de `Filament\Actions\*` (pas `Filament\Tables\Actions\*`).
- Mailables : trait `Queueable, SerializesModels`, `Content(view: 'emails.xxx')`, vue utilisant le composant `<x-mail::message>`. Pas de `->from()` explicite (config `MAIL_FROM_ADDRESS` par défaut, comme les mailables existants).
- Routes publiques POST nouvelles : middleware `throttle:6,1`.
- Modèles : `protected $guarded = [];` (pattern déjà en place partout dans ce projet).
- Pas de purification HTML sur le contenu `RichEditor` — dette technique déjà assumée par le projet (voir mémoire Phase 2), ne pas introduire de règle différente ici.
- `member_code` sur `Volunteer` reste inutilisé (acté dans la spec).

---

### Task 1: Candidature bénévole — formulaire public

**Files:**
- Create: `app/Http/Controllers/VolunteerController.php`
- Modify: `app/Http/Controllers/PageController.php` (supprimer la méthode `volunteer()`, devenue obsolète)
- Modify: `routes/web.php`
- Create: `resources/views/pages/volunteer.blade.php`
- Test: `tests/Feature/Public/VolunteerApplicationTest.php`

**Interfaces:**
- Produces: route nommée `volunteer` (GET `/devenir-benevole`), route nommée `volunteer.store` (POST `/devenir-benevole`). Task 2 s'appuie sur le modèle `Volunteer` déjà existant, pas sur ce contrôleur.

- [ ] **Step 1: Write the failing test**

```php
<?php

namespace Tests\Feature\Public;

use App\Models\Volunteer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VolunteerApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_formulaire_de_candidature_s_affiche(): void
    {
        $this->get('/devenir-benevole')->assertOk();
    }

    public function test_une_candidature_valide_est_enregistree(): void
    {
        $response = $this->post('/devenir-benevole', [
            'full_name' => 'Awa Ndiaye',
            'email' => 'awa@example.com',
            'phone' => '699000000',
            'country' => 'Cameroun',
            'city' => 'Douala',
            'motivation' => 'Je veux aider les orphelinats.',
        ]);

        $response->assertRedirect(route('volunteer'));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('volunteers', [
            'full_name' => 'Awa Ndiaye',
            'email' => 'awa@example.com',
            'status' => 'pending',
        ]);
    }

    public function test_la_candidature_echoue_sans_nom_ni_email(): void
    {
        $response = $this->post('/devenir-benevole', [
            'phone' => '699000000',
        ]);

        $response->assertSessionHasErrors(['full_name', 'email']);
        $this->assertDatabaseCount('volunteers', 0);
    }

    public function test_la_candidature_echoue_avec_un_email_invalide(): void
    {
        $response = $this->post('/devenir-benevole', [
            'full_name' => 'Awa Ndiaye',
            'email' => 'pas-un-email',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_plusieurs_candidatures_du_meme_email_sont_toutes_enregistrees(): void
    {
        Volunteer::factory()->create(['email' => 'awa@example.com']);

        $this->post('/devenir-benevole', [
            'full_name' => 'Awa Ndiaye',
            'email' => 'awa@example.com',
        ])->assertRedirect(route('volunteer'));

        $this->assertDatabaseCount('volunteers', 2);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=VolunteerApplicationTest`
Expected: FAIL (route `/devenir-benevole` en POST n'existe pas encore, la vue actuelle est `pages.coming-soon`).

- [ ] **Step 3: Create `app/Http/Controllers/VolunteerController.php`**

```php
<?php

namespace App\Http\Controllers;

use App\Models\Volunteer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VolunteerController extends Controller
{
    public function show(): View
    {
        return view('pages.volunteer');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'country' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'motivation' => ['nullable', 'string'],
        ]);

        Volunteer::create($data);

        return redirect()->route('volunteer')->with('status', 'Votre candidature a bien été envoyée, merci pour votre engagement !');
    }
}
```

- [ ] **Step 4: Create `resources/views/pages/volunteer.blade.php`**

```blade
@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-2xl px-4 py-12">
        <h1 class="text-3xl font-bold text-brand-dark">Devenir bénévole</h1>
        <p class="mt-2 text-brand-dark/70">Rejoignez l'équipe de bénévoles d'Exister et participez à nos actions sur le terrain.</p>

        @if (session('status'))
            <div class="mt-4 rounded-lg bg-green-50 p-4 text-sm text-green-700">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('volunteer.store') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-brand-dark">Nom complet</label>
                <input type="text" name="full_name" value="{{ old('full_name') }}" class="mt-1 w-full rounded-lg border-gray-300">
                @error('full_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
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
                <label class="block text-sm font-medium text-brand-dark">Pays</label>
                <input type="text" name="country" value="{{ old('country') }}" class="mt-1 w-full rounded-lg border-gray-300">
            </div>
            <div>
                <label class="block text-sm font-medium text-brand-dark">Ville</label>
                <input type="text" name="city" value="{{ old('city') }}" class="mt-1 w-full rounded-lg border-gray-300">
            </div>
            <div>
                <label class="block text-sm font-medium text-brand-dark">Motivation</label>
                <textarea name="motivation" rows="5" class="mt-1 w-full rounded-lg border-gray-300">{{ old('motivation') }}</textarea>
            </div>
            <button type="submit" class="rounded-full bg-brand-primary px-6 py-3 font-semibold text-white hover:bg-brand-dark">
                Envoyer ma candidature
            </button>
        </form>
    </section>
@endsection
```

- [ ] **Step 5: Modify `routes/web.php`**

Ajouter l'import et remplacer la ligne de route existante :

```php
use App\Http\Controllers\VolunteerController;
```

Remplacer :
```php
Route::get('/devenir-benevole', [PageController::class, 'volunteer'])->name('volunteer');
```
par :
```php
Route::get('/devenir-benevole', [VolunteerController::class, 'show'])->name('volunteer');
Route::post('/devenir-benevole', [VolunteerController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('volunteer.store');
```

- [ ] **Step 6: Modify `app/Http/Controllers/PageController.php`**

Supprimer entièrement la méthode `volunteer()` (lignes 55-62 dans le fichier actuel) — elle est remplacée par `VolunteerController`. Les imports restants (`ContactMessage`, `Page`, `TeamMember`, `RedirectResponse`, `Request`, `View`) restent tous utilisés par `about()`/`contactShow()`/`contactStore()`, aucun nettoyage d'import nécessaire.

- [ ] **Step 7: Run test to verify it passes**

Run: `php artisan test --filter=VolunteerApplicationTest`
Expected: PASS (5 tests)

- [ ] **Step 8: Commit**

```bash
git add app/Http/Controllers/VolunteerController.php app/Http/Controllers/PageController.php routes/web.php resources/views/pages/volunteer.blade.php tests/Feature/Public/VolunteerApplicationTest.php
git commit -m "feat: formulaire public de candidature benevole"
```

---

### Task 2: Emails d'approbation/rejet de candidature bénévole

**Files:**
- Create: `app/Mail/VolunteerApproved.php`
- Create: `app/Mail/VolunteerRejected.php`
- Create: `resources/views/emails/volunteer-approved.blade.php`
- Create: `resources/views/emails/volunteer-rejected.blade.php`
- Create: `app/Actions/NotifyVolunteerStatusChange.php`
- Modify: `app/Filament/Resources/Volunteers/Pages/EditVolunteer.php`
- Test: `tests/Feature/VolunteerStatusNotificationTest.php`

**Interfaces:**
- Consumes: `App\Models\Volunteer` (existant), `App\Enums\VolunteerStatus` (existant, cases `Pending`/`Approved`/`Rejected`).
- Produces: `App\Actions\NotifyVolunteerStatusChange::handle(Volunteer $volunteer): void` — appelée après tout changement de statut.

- [ ] **Step 1: Write the failing test**

```php
<?php

namespace Tests\Feature;

use App\Actions\NotifyVolunteerStatusChange;
use App\Enums\VolunteerStatus;
use App\Filament\Resources\Volunteers\Pages\EditVolunteer;
use App\Mail\VolunteerApproved;
use App\Mail\VolunteerRejected;
use App\Models\User;
use App\Models\Volunteer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class VolunteerStatusNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_une_candidature_approuvee_envoie_l_email_d_acceptation(): void
    {
        Mail::fake();
        $benevole = Volunteer::factory()->create(['status' => VolunteerStatus::Approved]);

        app(NotifyVolunteerStatusChange::class)->handle($benevole);

        Mail::assertSent(VolunteerApproved::class, fn (VolunteerApproved $mail) => $mail->hasTo($benevole->email) && $mail->volunteer->is($benevole));
    }

    public function test_une_candidature_refusee_envoie_l_email_de_refus(): void
    {
        Mail::fake();
        $benevole = Volunteer::factory()->create(['status' => VolunteerStatus::Rejected]);

        app(NotifyVolunteerStatusChange::class)->handle($benevole);

        Mail::assertSent(VolunteerRejected::class, fn (VolunteerRejected $mail) => $mail->hasTo($benevole->email) && $mail->volunteer->is($benevole));
    }

    public function test_une_candidature_en_attente_n_envoie_aucun_email(): void
    {
        Mail::fake();
        $benevole = Volunteer::factory()->create(['status' => VolunteerStatus::Pending]);

        app(NotifyVolunteerStatusChange::class)->handle($benevole);

        Mail::assertNothingSent();
    }

    public function test_approuver_une_candidature_dans_l_admin_declenche_l_email(): void
    {
        Mail::fake();
        $this->actingAs(User::factory()->admin()->create());
        $benevole = Volunteer::factory()->create(['status' => VolunteerStatus::Pending]);

        Livewire::test(EditVolunteer::class, ['record' => $benevole->getRouteKey()])
            ->fillForm(['status' => 'approved'])
            ->call('save');

        Mail::assertSent(VolunteerApproved::class, fn (VolunteerApproved $mail) => $mail->hasTo($benevole->email));
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=VolunteerStatusNotificationTest`
Expected: FAIL (classes `NotifyVolunteerStatusChange`, `VolunteerApproved`, `VolunteerRejected` n'existent pas encore).

- [ ] **Step 3: Create `app/Mail/VolunteerApproved.php`**

```php
<?php

namespace App\Mail;

use App\Models\Volunteer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VolunteerApproved extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Volunteer $volunteer)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Votre candidature de bénévole est acceptée');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.volunteer-approved');
    }
}
```

- [ ] **Step 4: Create `app/Mail/VolunteerRejected.php`**

```php
<?php

namespace App\Mail;

use App\Models\Volunteer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VolunteerRejected extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Volunteer $volunteer)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Concernant votre candidature de bénévole');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.volunteer-rejected');
    }
}
```

- [ ] **Step 5: Create `resources/views/emails/volunteer-approved.blade.php`**

```blade
<x-mail::message>
# Bienvenue parmi nos bénévoles, {{ $volunteer->full_name }} !

Votre candidature a été acceptée. Nous reviendrons vers vous très prochainement pour vous proposer vos premières missions.

Merci pour votre engagement,<br>
{{ config('app.name') }}
</x-mail::message>
```

- [ ] **Step 6: Create `resources/views/emails/volunteer-rejected.blade.php`**

```blade
<x-mail::message>
# Concernant votre candidature de bénévole

Bonjour {{ $volunteer->full_name }},

Nous vous remercions pour l'intérêt porté à Exister. Après étude, nous ne sommes pas en mesure de donner suite à votre candidature pour le moment.

N'hésitez pas à nous recontacter à l'avenir,<br>
{{ config('app.name') }}
</x-mail::message>
```

- [ ] **Step 7: Create `app/Actions/NotifyVolunteerStatusChange.php`**

```php
<?php

namespace App\Actions;

use App\Enums\VolunteerStatus;
use App\Mail\VolunteerApproved;
use App\Mail\VolunteerRejected;
use App\Models\Volunteer;
use Illuminate\Support\Facades\Mail;

class NotifyVolunteerStatusChange
{
    public function handle(Volunteer $volunteer): void
    {
        match ($volunteer->status) {
            VolunteerStatus::Approved => Mail::to($volunteer->email)->send(new VolunteerApproved($volunteer)),
            VolunteerStatus::Rejected => Mail::to($volunteer->email)->send(new VolunteerRejected($volunteer)),
            default => null,
        };
    }
}
```

- [ ] **Step 8: Modify `app/Filament/Resources/Volunteers/Pages/EditVolunteer.php`**

```php
<?php

namespace App\Filament\Resources\Volunteers\Pages;

use App\Actions\NotifyVolunteerStatusChange;
use App\Filament\Resources\Volunteers\VolunteerResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditVolunteer extends EditRecord
{
    protected static string $resource = VolunteerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        if ($this->record->wasChanged('status')) {
            app(NotifyVolunteerStatusChange::class)->handle($this->record);
        }
    }
}
```

- [ ] **Step 9: Run test to verify it passes**

Run: `php artisan test --filter=VolunteerStatusNotificationTest`
Expected: PASS (4 tests)

- [ ] **Step 10: Commit**

```bash
git add app/Mail/VolunteerApproved.php app/Mail/VolunteerRejected.php resources/views/emails/volunteer-approved.blade.php resources/views/emails/volunteer-rejected.blade.php app/Actions/NotifyVolunteerStatusChange.php app/Filament/Resources/Volunteers/Pages/EditVolunteer.php tests/Feature/VolunteerStatusNotificationTest.php
git commit -m "feat: notification email a l approbation ou au refus d une candidature benevole"
```

---

### Task 3: Newsletter — inscription et confirmation (double opt-in)

**Files:**
- Create: `app/Http/Controllers/NewsletterController.php`
- Create: `app/Mail/NewsletterConfirmation.php`
- Create: `resources/views/emails/newsletter-confirmation.blade.php`
- Create: `resources/views/pages/newsletter-confirmed.blade.php`
- Modify: `routes/web.php`
- Modify: `resources/views/partials/footer.blade.php`
- Test: `tests/Feature/Public/NewsletterSubscriptionTest.php`

**Interfaces:**
- Consumes: `App\Models\NewsletterSubscriber` (existant, colonnes `email`, `token`, `confirmed_at`, `unsubscribed_at`).
- Produces: `NewsletterController::store()`, `NewsletterController::confirm(string $token)`, routes nommées `newsletter.store` (POST `/newsletter`) et `newsletter.confirm` (GET `/newsletter/confirmer/{token}`). Task 4 ajoute `unsubscribe()` sur ce même contrôleur.

- [ ] **Step 1: Write the failing test**

```php
<?php

namespace Tests\Feature\Public;

use App\Mail\NewsletterConfirmation;
use App\Models\NewsletterSubscriber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NewsletterSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_une_inscription_valide_cree_l_abonne_et_envoie_l_email_de_confirmation(): void
    {
        Mail::fake();

        $this->post('/newsletter', ['email' => 'awa@example.com'])
            ->assertRedirect();

        $this->assertDatabaseHas('newsletter_subscribers', [
            'email' => 'awa@example.com',
            'confirmed_at' => null,
        ]);

        Mail::assertSent(NewsletterConfirmation::class, fn (NewsletterConfirmation $mail) => $mail->hasTo('awa@example.com'));
    }

    public function test_l_inscription_echoue_avec_un_email_invalide(): void
    {
        $this->post('/newsletter', ['email' => 'pas-un-email'])
            ->assertSessionHasErrors('email');
    }

    public function test_un_abonne_deja_actif_ne_recoit_pas_un_second_email(): void
    {
        Mail::fake();
        NewsletterSubscriber::factory()->create(['email' => 'awa@example.com', 'unsubscribed_at' => null]);

        $this->post('/newsletter', ['email' => 'awa@example.com']);

        Mail::assertNothingSent();
        $this->assertDatabaseCount('newsletter_subscribers', 1);
    }

    public function test_confirmer_avec_un_token_valide_renseigne_confirmed_at(): void
    {
        $abonne = NewsletterSubscriber::factory()->create(['token' => 'jeton-valide', 'confirmed_at' => null]);

        $this->get('/newsletter/confirmer/jeton-valide')->assertOk();

        $this->assertNotNull($abonne->fresh()->confirmed_at);
    }

    public function test_confirmer_avec_un_token_inconnu_renvoie_une_404(): void
    {
        $this->get('/newsletter/confirmer/jeton-inexistant')->assertNotFound();
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=NewsletterSubscriptionTest`
Expected: FAIL (routes `/newsletter` et `/newsletter/confirmer/{token}` n'existent pas).

- [ ] **Step 3: Create `app/Http/Controllers/NewsletterController.php`**

```php
<?php

namespace App\Http\Controllers;

use App\Mail\NewsletterConfirmation;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class NewsletterController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $subscriber = NewsletterSubscriber::where('email', $data['email'])->first();

        if ($subscriber && is_null($subscriber->unsubscribed_at)) {
            return back()->with('status', 'Vous êtes déjà inscrit·e à la newsletter.');
        }

        if ($subscriber) {
            // Réabonnement après désabonnement : on régénère le token (l'ancien lien de
            // désabonnement ne doit plus s'appliquer à ce nouveau cycle) et on redemande
            // confirmation, pour rester cohérent avec le principe du double opt-in.
            $subscriber->update([
                'token' => Str::random(64),
                'unsubscribed_at' => null,
                'confirmed_at' => null,
            ]);
        } else {
            $subscriber = NewsletterSubscriber::create([
                'email' => $data['email'],
                'token' => Str::random(64),
            ]);
        }

        Mail::to($subscriber->email)->send(new NewsletterConfirmation($subscriber));

        return back()->with('status', 'Vérifiez votre boîte mail pour confirmer votre inscription à la newsletter.');
    }

    public function confirm(string $token): View
    {
        $subscriber = NewsletterSubscriber::where('token', $token)->firstOrFail();

        if (is_null($subscriber->confirmed_at)) {
            $subscriber->update(['confirmed_at' => now()]);
        }

        return view('pages.newsletter-confirmed');
    }
}
```

- [ ] **Step 4: Create `app/Mail/NewsletterConfirmation.php`**

```php
<?php

namespace App\Mail;

use App\Models\NewsletterSubscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewsletterConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly NewsletterSubscriber $subscriber)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Confirmez votre inscription à la newsletter Exister');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.newsletter-confirmation');
    }
}
```

- [ ] **Step 5: Create `resources/views/emails/newsletter-confirmation.blade.php`**

```blade
<x-mail::message>
# Confirmez votre inscription

Merci de votre intérêt pour l'actualité d'Exister ! Cliquez sur le bouton ci-dessous pour confirmer votre inscription à la newsletter.

<x-mail::button :url="route('newsletter.confirm', $subscriber->token)">
Confirmer mon inscription
</x-mail::button>

Si vous n'êtes pas à l'origine de cette demande, vous pouvez ignorer cet email.

{{ config('app.name') }}
</x-mail::message>
```

- [ ] **Step 6: Create `resources/views/pages/newsletter-confirmed.blade.php`**

```blade
@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-2xl px-4 py-16 text-center">
        <h1 class="text-3xl font-bold text-brand-dark">Inscription confirmée</h1>
        <p class="mt-4 text-brand-dark/70">Merci ! Vous recevrez désormais les actualités d'Exister par email.</p>
    </section>
@endsection
```

- [ ] **Step 7: Modify `routes/web.php`**

Ajouter l'import :
```php
use App\Http\Controllers\NewsletterController;
```

Ajouter, après la route `volunteer.store` :
```php
Route::post('/newsletter', [NewsletterController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('newsletter.store');
Route::get('/newsletter/confirmer/{token}', [NewsletterController::class, 'confirm'])->name('newsletter.confirm');
```

- [ ] **Step 8: Modify `resources/views/partials/footer.blade.php`**

Insérer ce bloc entre la fermeture de la `<div class="mx-auto grid ...">` (grille à 3 colonnes) et la barre de copyright (`<div class="border-t border-white/10 py-4 text-center text-xs text-white/60">`) :

```blade
<div class="border-t border-white/10 px-4 py-8">
    <div class="mx-auto max-w-6xl">
        @if (session('status'))
            <p class="mb-3 text-sm text-white/90">{{ session('status') }}</p>
        @endif
        <form method="POST" action="{{ route('newsletter.store') }}" class="flex flex-col gap-2 sm:flex-row sm:items-start">
            @csrf
            <div class="flex-1">
                <input type="email" name="email" placeholder="Votre email" value="{{ old('email') }}" class="w-full rounded-lg border-0 px-4 py-2 text-brand-dark">
                @error('email') <p class="mt-1 text-sm text-red-300">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="rounded-full bg-brand-primary px-6 py-2 font-semibold text-white hover:bg-white hover:text-brand-dark">
                S'inscrire à la newsletter
            </button>
        </form>
    </div>
</div>
```

- [ ] **Step 9: Run test to verify it passes**

Run: `php artisan test --filter=NewsletterSubscriptionTest`
Expected: PASS (5 tests)

- [ ] **Step 10: Commit**

```bash
git add app/Http/Controllers/NewsletterController.php app/Mail/NewsletterConfirmation.php resources/views/emails/newsletter-confirmation.blade.php resources/views/pages/newsletter-confirmed.blade.php routes/web.php resources/views/partials/footer.blade.php tests/Feature/Public/NewsletterSubscriptionTest.php
git commit -m "feat: inscription newsletter en double opt-in"
```

---

### Task 4: Newsletter — désabonnement et réabonnement

**Files:**
- Modify: `app/Http/Controllers/NewsletterController.php`
- Modify: `routes/web.php`
- Create: `resources/views/pages/newsletter-unsubscribed.blade.php`
- Test: `tests/Feature/Public/NewsletterUnsubscribeTest.php`

**Interfaces:**
- Consumes: `NewsletterController` (Task 3), route `newsletter.store` (Task 3).
- Produces: `NewsletterController::unsubscribe(string $token)`, route nommée `newsletter.unsubscribe` (GET `/newsletter/desabonnement/{token}`) — consommée par le lien de désabonnement des campagnes (Task 6).

- [ ] **Step 1: Write the failing test**

```php
<?php

namespace Tests\Feature\Public;

use App\Models\NewsletterSubscriber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NewsletterUnsubscribeTest extends TestCase
{
    use RefreshDatabase;

    public function test_se_desabonner_avec_un_token_valide_renseigne_unsubscribed_at(): void
    {
        $abonne = NewsletterSubscriber::factory()->create(['token' => 'jeton-actif']);

        $this->get('/newsletter/desabonnement/jeton-actif')->assertOk();

        $this->assertNotNull($abonne->fresh()->unsubscribed_at);
    }

    public function test_se_desabonner_avec_un_token_inconnu_renvoie_une_404(): void
    {
        $this->get('/newsletter/desabonnement/jeton-inexistant')->assertNotFound();
    }

    public function test_se_reinscrire_apres_desabonnement_regenere_le_token_et_redemande_confirmation(): void
    {
        Mail::fake();
        $ancienToken = 'ancien-jeton';
        $abonne = NewsletterSubscriber::factory()->create([
            'email' => 'awa@example.com',
            'token' => $ancienToken,
            'confirmed_at' => now(),
            'unsubscribed_at' => now(),
        ]);

        $this->post('/newsletter', ['email' => 'awa@example.com']);

        $abonne->refresh();
        $this->assertNull($abonne->unsubscribed_at);
        $this->assertNull($abonne->confirmed_at);
        $this->assertNotSame($ancienToken, $abonne->token);
    }

    public function test_l_ancien_lien_de_desabonnement_devient_invalide_apres_reinscription(): void
    {
        // Le token change au réabonnement, donc l'ancien lien renvoie 404 plutôt que de
        // désabonner silencieusement le nouveau cycle d'inscription.
        $abonne = NewsletterSubscriber::factory()->create([
            'token' => 'ancien-jeton',
            'unsubscribed_at' => now(),
        ]);
        Mail::fake();

        $this->post('/newsletter', ['email' => $abonne->email]);

        $this->get('/newsletter/desabonnement/ancien-jeton')->assertNotFound();
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=NewsletterUnsubscribeTest`
Expected: FAIL (route `/newsletter/desabonnement/{token}` n'existe pas).

- [ ] **Step 3: Modify `app/Http/Controllers/NewsletterController.php`**

Ajouter cette méthode à la fin de la classe (avant l'accolade fermante) :

```php
    public function unsubscribe(string $token): View
    {
        $subscriber = NewsletterSubscriber::where('token', $token)->firstOrFail();

        $subscriber->update(['unsubscribed_at' => now()]);

        return view('pages.newsletter-unsubscribed');
    }
```

- [ ] **Step 4: Create `resources/views/pages/newsletter-unsubscribed.blade.php`**

```blade
@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-2xl px-4 py-16 text-center">
        <h1 class="text-3xl font-bold text-brand-dark">Désabonnement confirmé</h1>
        <p class="mt-4 text-brand-dark/70">Vous ne recevrez plus les emails de la newsletter Exister. Vous pouvez vous réinscrire à tout moment.</p>
    </section>
@endsection
```

- [ ] **Step 5: Modify `routes/web.php`**

Ajouter, après la route `newsletter.confirm` :
```php
Route::get('/newsletter/desabonnement/{token}', [NewsletterController::class, 'unsubscribe'])->name('newsletter.unsubscribe');
```

- [ ] **Step 6: Run test to verify it passes**

Run: `php artisan test --filter=NewsletterUnsubscribeTest`
Expected: PASS (4 tests)

- [ ] **Step 7: Commit**

```bash
git add app/Http/Controllers/NewsletterController.php routes/web.php resources/views/pages/newsletter-unsubscribed.blade.php tests/Feature/Public/NewsletterUnsubscribeTest.php
git commit -m "feat: desabonnement et reabonnement newsletter"
```

---

### Task 5: NewsletterCampaign — modèle, migration, ressource Filament (brouillon)

**Files:**
- Create: `database/migrations/2026_08_17_000001_create_newsletter_campaigns_table.php`
- Create: `app/Models/NewsletterCampaign.php`
- Create: `database/factories/NewsletterCampaignFactory.php`
- Create: `app/Filament/Resources/NewsletterCampaigns/NewsletterCampaignResource.php`
- Create: `app/Filament/Resources/NewsletterCampaigns/Schemas/NewsletterCampaignForm.php`
- Create: `app/Filament/Resources/NewsletterCampaigns/Tables/NewsletterCampaignsTable.php`
- Create: `app/Filament/Resources/NewsletterCampaigns/Pages/ListNewsletterCampaigns.php`
- Create: `app/Filament/Resources/NewsletterCampaigns/Pages/CreateNewsletterCampaign.php`
- Create: `app/Filament/Resources/NewsletterCampaigns/Pages/EditNewsletterCampaign.php`
- Test: `tests/Feature/NewsletterCampaignAdminTest.php`

**Interfaces:**
- Produces: `App\Models\NewsletterCampaign` (`subject`, `body`, `sent_at`, `recipients_count`, méthode `isSent(): bool`), route Filament `newsletter-campaigns`. Task 6 modifie `NewsletterCampaignsTable` pour ajouter l'action d'envoi et consomme le modèle.

- [ ] **Step 1: Write the failing test**

```php
<?php

namespace Tests\Feature;

use App\Filament\Resources\NewsletterCampaigns\Pages\EditNewsletterCampaign;
use App\Models\NewsletterCampaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NewsletterCampaignAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_la_page_liste_des_campagnes_repond(): void
    {
        $this->get('/admin/newsletter-campaigns')->assertOk();
    }

    public function test_une_campagne_brouillon_peut_etre_modifiee(): void
    {
        $campagne = NewsletterCampaign::factory()->create(['subject' => 'Ancien objet']);

        Livewire::test(EditNewsletterCampaign::class, ['record' => $campagne->getRouteKey()])
            ->fillForm(['subject' => 'Nouvel objet'])
            ->call('save');

        $this->assertSame('Nouvel objet', $campagne->fresh()->subject);
    }

    public function test_une_campagne_deja_envoyee_ne_peut_plus_etre_modifiee(): void
    {
        $campagne = NewsletterCampaign::factory()->create([
            'subject' => 'Objet envoyé',
            'sent_at' => now(),
        ]);

        Livewire::test(EditNewsletterCampaign::class, ['record' => $campagne->getRouteKey()])
            ->fillForm(['subject' => 'Tentative de modification'])
            ->call('save');

        $this->assertSame('Objet envoyé', $campagne->fresh()->subject);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=NewsletterCampaignAdminTest`
Expected: FAIL (le modèle et la table `newsletter_campaigns` n'existent pas).

- [ ] **Step 3: Create `database/migrations/2026_08_17_000001_create_newsletter_campaigns_table.php`**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('newsletter_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('subject');
            $table->longText('body');
            $table->timestamp('sent_at')->nullable();
            $table->unsignedInteger('recipients_count')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletter_campaigns');
    }
};
```

- [ ] **Step 4: Create `app/Models/NewsletterCampaign.php`**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NewsletterCampaign extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime'];
    }

    public function isSent(): bool
    {
        return ! is_null($this->sent_at);
    }
}
```

- [ ] **Step 5: Create `database/factories/NewsletterCampaignFactory.php`**

```php
<?php

namespace Database\Factories;

use App\Models\NewsletterCampaign;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NewsletterCampaign>
 */
class NewsletterCampaignFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subject' => fake()->sentence(),
            'body' => '<p>'.fake()->paragraph().'</p>',
        ];
    }
}
```

- [ ] **Step 6: Create `app/Filament/Resources/NewsletterCampaigns/Schemas/NewsletterCampaignForm.php`**

```php
<?php

namespace App\Filament\Resources\NewsletterCampaigns\Schemas;

use App\Models\NewsletterCampaign;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class NewsletterCampaignForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('subject')->label('Objet')
                    ->required()
                    ->disabled(fn (?NewsletterCampaign $record) => $record?->isSent() ?? false),
                RichEditor::make('body')->label('Contenu')
                    ->required()
                    ->columnSpanFull()
                    ->disabled(fn (?NewsletterCampaign $record) => $record?->isSent() ?? false),
            ]);
    }
}
```

- [ ] **Step 7: Create `app/Filament/Resources/NewsletterCampaigns/Tables/NewsletterCampaignsTable.php`**

```php
<?php

namespace App\Filament\Resources\NewsletterCampaigns\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class NewsletterCampaignsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('subject')->label('Objet')
                    ->searchable(),
                TextColumn::make('sent_at')->label('Envoyée le')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Brouillon')
                    ->sortable(),
                TextColumn::make('recipients_count')->label('Destinataires')
                    ->numeric(),
                TextColumn::make('created_at')->label('Créée le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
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

- [ ] **Step 8: Create `app/Filament/Resources/NewsletterCampaigns/NewsletterCampaignResource.php`**

```php
<?php

namespace App\Filament\Resources\NewsletterCampaigns;

use App\Filament\Resources\NewsletterCampaigns\Pages\CreateNewsletterCampaign;
use App\Filament\Resources\NewsletterCampaigns\Pages\EditNewsletterCampaign;
use App\Filament\Resources\NewsletterCampaigns\Pages\ListNewsletterCampaigns;
use App\Filament\Resources\NewsletterCampaigns\Schemas\NewsletterCampaignForm;
use App\Filament\Resources\NewsletterCampaigns\Tables\NewsletterCampaignsTable;
use App\Models\NewsletterCampaign;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class NewsletterCampaignResource extends Resource
{
    protected static ?string $model = NewsletterCampaign::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|\UnitEnum|null $navigationGroup = 'Engagement';

    protected static ?int $navigationSort = 35;

    protected static ?string $modelLabel = 'Campagne newsletter';

    protected static ?string $pluralModelLabel = 'Campagnes newsletter';

    public static function form(Schema $schema): Schema
    {
        return NewsletterCampaignForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return NewsletterCampaignsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNewsletterCampaigns::route('/'),
            'create' => CreateNewsletterCampaign::route('/create'),
            'edit' => EditNewsletterCampaign::route('/{record}/edit'),
        ];
    }
}
```

- [ ] **Step 9: Create the three page classes**

`app/Filament/Resources/NewsletterCampaigns/Pages/ListNewsletterCampaigns.php`:
```php
<?php

namespace App\Filament\Resources\NewsletterCampaigns\Pages;

use App\Filament\Resources\NewsletterCampaigns\NewsletterCampaignResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListNewsletterCampaigns extends ListRecords
{
    protected static string $resource = NewsletterCampaignResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
```

`app/Filament/Resources/NewsletterCampaigns/Pages/CreateNewsletterCampaign.php`:
```php
<?php

namespace App\Filament\Resources\NewsletterCampaigns\Pages;

use App\Filament\Resources\NewsletterCampaigns\NewsletterCampaignResource;
use Filament\Resources\Pages\CreateRecord;

class CreateNewsletterCampaign extends CreateRecord
{
    protected static string $resource = NewsletterCampaignResource::class;
}
```

`app/Filament/Resources/NewsletterCampaigns/Pages/EditNewsletterCampaign.php`:
```php
<?php

namespace App\Filament\Resources\NewsletterCampaigns\Pages;

use App\Filament\Resources\NewsletterCampaigns\NewsletterCampaignResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditNewsletterCampaign extends EditRecord
{
    protected static string $resource = NewsletterCampaignResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
```

- [ ] **Step 10: Run test to verify it passes**

Run: `php artisan test --filter=NewsletterCampaignAdminTest`
Expected: PASS (3 tests)

- [ ] **Step 11: Commit**

```bash
git add database/migrations/2026_08_17_000001_create_newsletter_campaigns_table.php app/Models/NewsletterCampaign.php database/factories/NewsletterCampaignFactory.php app/Filament/Resources/NewsletterCampaigns tests/Feature/NewsletterCampaignAdminTest.php
git commit -m "feat: ressource admin campagnes newsletter (brouillon)"
```

---

### Task 6: NewsletterCampaign — envoi (Job, Mailable, action Filament)

**Files:**
- Create: `app/Jobs/SendNewsletterCampaignJob.php`
- Create: `app/Mail/NewsletterCampaignMail.php`
- Create: `resources/views/emails/newsletter-campaign.blade.php`
- Modify: `app/Filament/Resources/NewsletterCampaigns/Tables/NewsletterCampaignsTable.php`
- Test: `tests/Feature/NewsletterCampaignSendTest.php`

**Interfaces:**
- Consumes: `App\Models\NewsletterCampaign` (Task 5), `App\Models\NewsletterSubscriber` (existant), route `newsletter.unsubscribe` (Task 4).
- Produces: `SendNewsletterCampaignJob(NewsletterCampaign $campaign)` dispatchable en queue.

- [ ] **Step 1: Write the failing test**

```php
<?php

namespace Tests\Feature;

use App\Filament\Resources\NewsletterCampaigns\Pages\ListNewsletterCampaigns;
use App\Jobs\SendNewsletterCampaignJob;
use App\Mail\NewsletterCampaignMail;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class NewsletterCampaignSendTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_job_n_envoie_qu_aux_abonnes_confirmes_et_actifs(): void
    {
        Mail::fake();
        $campagne = NewsletterCampaign::factory()->create();
        $confirmeActif = NewsletterSubscriber::factory()->create(['confirmed_at' => now(), 'unsubscribed_at' => null]);
        NewsletterSubscriber::factory()->create(['confirmed_at' => null, 'unsubscribed_at' => null]);
        NewsletterSubscriber::factory()->create(['confirmed_at' => now(), 'unsubscribed_at' => now()]);

        (new SendNewsletterCampaignJob($campagne))->handle();

        Mail::assertSent(NewsletterCampaignMail::class, 1);
        Mail::assertSent(NewsletterCampaignMail::class, fn (NewsletterCampaignMail $mail) => $mail->hasTo($confirmeActif->email));
    }

    public function test_le_job_renseigne_sent_at_et_recipients_count(): void
    {
        Mail::fake();
        $campagne = NewsletterCampaign::factory()->create();
        NewsletterSubscriber::factory()->count(3)->create(['confirmed_at' => now(), 'unsubscribed_at' => null]);

        (new SendNewsletterCampaignJob($campagne))->handle();

        $campagne->refresh();
        $this->assertNotNull($campagne->sent_at);
        $this->assertSame(3, $campagne->recipients_count);
    }

    public function test_un_echec_d_envoi_individuel_n_interrompt_pas_le_reste_de_la_campagne(): void
    {
        Mail::shouldReceive('to')->andReturnSelf();
        Mail::shouldReceive('send')->andThrow(new Exception('SMTP erreur'));
        $campagne = NewsletterCampaign::factory()->create();
        NewsletterSubscriber::factory()->count(2)->create(['confirmed_at' => now(), 'unsubscribed_at' => null]);

        (new SendNewsletterCampaignJob($campagne))->handle();

        $campagne->refresh();
        $this->assertNotNull($campagne->sent_at);
        $this->assertSame(0, $campagne->recipients_count);
    }

    public function test_l_action_envoyer_met_en_file_le_job_d_envoi(): void
    {
        Queue::fake();
        $this->actingAs(User::factory()->admin()->create());
        $campagne = NewsletterCampaign::factory()->create();

        Livewire::test(ListNewsletterCampaigns::class)
            ->callTableAction('send', $campagne);

        Queue::assertPushed(SendNewsletterCampaignJob::class, fn (SendNewsletterCampaignJob $job) => $job->campaign->is($campagne));
    }

    public function test_l_action_envoyer_n_est_pas_visible_sur_une_campagne_deja_envoyee(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $campagne = NewsletterCampaign::factory()->create(['sent_at' => now()]);

        Livewire::test(ListNewsletterCampaigns::class)
            ->assertTableActionHidden('send', $campagne);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=NewsletterCampaignSendTest`
Expected: FAIL (`SendNewsletterCampaignJob` et `NewsletterCampaignMail` n'existent pas, l'action `send` n'existe pas sur la table).

- [ ] **Step 3: Create `app/Mail/NewsletterCampaignMail.php`**

```php
<?php

namespace App\Mail;

use App\Models\NewsletterCampaign;
use App\Models\NewsletterSubscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewsletterCampaignMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly NewsletterCampaign $campaign,
        public readonly NewsletterSubscriber $subscriber,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->campaign->subject);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.newsletter-campaign');
    }
}
```

- [ ] **Step 4: Create `resources/views/emails/newsletter-campaign.blade.php`**

```blade
<x-mail::message>
{!! $campaign->body !!}

---

<x-mail::button :url="route('newsletter.unsubscribe', $subscriber->token)" color="gray">
Se désabonner
</x-mail::button>
</x-mail::message>
```

- [ ] **Step 5: Create `app/Jobs/SendNewsletterCampaignJob.php`**

```php
<?php

namespace App\Jobs;

use App\Mail\NewsletterCampaignMail;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSubscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendNewsletterCampaignJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public readonly NewsletterCampaign $campaign)
    {
    }

    public function handle(): void
    {
        $abonnes = NewsletterSubscriber::whereNotNull('confirmed_at')
            ->whereNull('unsubscribed_at')
            ->get();

        $envoyes = 0;

        foreach ($abonnes as $abonne) {
            try {
                Mail::to($abonne->email)->send(new NewsletterCampaignMail($this->campaign, $abonne));
                $envoyes++;
            } catch (Throwable $e) {
                // Un échec d'envoi individuel (email invalide, etc.) ne doit pas interrompre
                // le reste de la campagne — on logue et on continue.
                Log::warning("Échec d'envoi de la campagne newsletter à un abonné", [
                    'campaign_id' => $this->campaign->id,
                    'subscriber_id' => $abonne->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->campaign->update([
            'sent_at' => now(),
            'recipients_count' => $envoyes,
        ]);
    }
}
```

- [ ] **Step 6: Modify `app/Filament/Resources/NewsletterCampaigns/Tables/NewsletterCampaignsTable.php`**

Remplacer le contenu du fichier en entier par :

```php
<?php

namespace App\Filament\Resources\NewsletterCampaigns\Tables;

use App\Jobs\SendNewsletterCampaignJob;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSubscriber;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class NewsletterCampaignsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('subject')->label('Objet')
                    ->searchable(),
                TextColumn::make('sent_at')->label('Envoyée le')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Brouillon')
                    ->sortable(),
                TextColumn::make('recipients_count')->label('Destinataires')
                    ->numeric(),
                TextColumn::make('created_at')->label('Créée le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('send')
                    ->label('Envoyer')
                    ->visible(fn (NewsletterCampaign $record) => is_null($record->sent_at))
                    ->requiresConfirmation()
                    ->modalDescription(fn () => 'Envoyer cette campagne à '.NewsletterSubscriber::whereNotNull('confirmed_at')->whereNull('unsubscribed_at')->count().' abonné(s) confirmé(s) ?')
                    ->action(fn (NewsletterCampaign $record) => SendNewsletterCampaignJob::dispatch($record)),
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

- [ ] **Step 7: Run test to verify it passes**

Run: `php artisan test --filter=NewsletterCampaignSendTest`
Expected: PASS (5 tests)

- [ ] **Step 8: Run the full test suite**

Run: `php artisan test`
Expected: PASS (tous les tests, y compris ceux des phases précédentes)

- [ ] **Step 9: Commit**

```bash
git add app/Mail/NewsletterCampaignMail.php resources/views/emails/newsletter-campaign.blade.php app/Jobs/SendNewsletterCampaignJob.php app/Filament/Resources/NewsletterCampaigns/Tables/NewsletterCampaignsTable.php tests/Feature/NewsletterCampaignSendTest.php
git commit -m "feat: envoi de campagnes newsletter aux abonnes confirmes"
```
