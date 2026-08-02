# Phase 4 — Comptes publics, adhésion et parrainage actif — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Introduce real public accounts (registration, login, password reset, email verification) for the Exister NGO site, then build paid membership (cotisation) and an active referral-credit system on top of them.

**Architecture:** Laravel Breeze (Blade stack) provides the authentication scaffolding, restyled to match the existing public charte graphique. Membership payment reuses the `CamPayGateway`/`PayPalGateway` services built in Phase 3 unchanged. The Phase 3 payment-confirmation action (`ConfirmDonation`) and both webhook controllers are generalized to handle `Donation` or `Membership` interchangeably, so the "never trust the webhook, always re-verify server-side" security guarantee and the idempotence guarantee are written once and apply to both payment types. Referral credits are a small auditable ledger (`ReferralCredit`), never a mutable balance field.

**Tech Stack:** Laravel 12, Laravel Breeze 2.x (Blade stack), Filament 4, existing `App\Services\Payments\CamPayGateway`/`PayPalGateway`, PHPUnit feature tests with `Http::fake()`.

## Global Constraints

- Money is never a float outside a `number_format()`/display call. `Membership.amount` and `ReferralCredit.amount` are `decimal:2` casts; any credit-sum arithmetic in application code uses `bcadd`/`bcsub`/`bccomp` on string values, never native float math.
- French UI/copy throughout every new page, email, and admin label.
- Commit messages: French, `feat:`/`fix:`/`test:` prefix, ending with `Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>` — **use two separate `-m` flags** (`git commit -m "subject" -m "Co-Authored-By: ..."`), never a heredoc — heredocs have repeatedly and silently dropped the trailer in this environment.
- All new public pages (inscription, connexion, mot de passe oublié, espace membre) follow `docs/charte-graphique.md` — bleu primaire `#4064c2`, bleu nuit `#032e42`, police Epilogue, logos existants — the same charte already applied throughout Phases 2-3. Breeze's default styling is replaced, not kept.
- Membership payment mirrors the Donation form's channel/currency/minimum rules exactly: `mobile_money` (CamPay) is XAF with a 500 XAF minimum; `paypal` is EUR with a 1 € minimum. This is a direct extension of the already-approved Phase 3 pattern, not a new decision.
- Referral credit consumption applies only to XAF (`mobile_money`) membership payments — a member renewing via PayPal (EUR) does not consume or mix with XAF-denominated credits; those credits remain `available` for a future XAF renewal. This avoids an undefined currency-conversion rule.
- `/mon-compte` and every membership-payment route require `auth` + `verified` middleware. Public browsing (dons, actualités, projets, etc.) stays unauthenticated, unchanged.
- Webhook routes (`/webhooks/campay`, `/webhooks/paypal`) stay CSRF-exempt (`webhooks/*`, already configured in `bootstrap/app.php`) — no change needed there. All new auth/membership routes use normal CSRF protection.
- Tests exercise real behavior: `Http::fake()` simulates CamPay/PayPal HTTP responses, but application logic (status transitions, credit creation/consumption, idempotence, email dispatch) is verified against real database state, never mocked.
- Out of scope for this plan: volunteer application form, newsletter double opt-in (Phase 5); i18n/SEO/accessibility/RGPD (Phase 6); production migration (Phase 7).

---

### Task 1: Data model — `Membership` additions, `ReferralCredit`, `User` relations

**Files:**
- Create: `database/migrations/2026_08_04_000001_add_payment_columns_to_memberships_table.php`
- Create: `database/migrations/2026_08_04_000002_create_referral_credits_table.php`
- Create: `app/Enums/ReferralCreditStatus.php`
- Create: `app/Models/ReferralCredit.php`
- Create: `database/factories/ReferralCreditFactory.php`
- Modify: `app/Models/Membership.php`
- Modify: `app/Models/User.php`
- Modify: `database/factories/MembershipFactory.php`
- Test: `tests/Feature/ReferralCreditTest.php`

**Interfaces:**
- Consumes: existing `App\Models\User` (`referral_code`, `referred_by`), existing `App\Models\Membership` (`amount` decimal:2, `currency`, `status` cast to `App\Enums\MembershipStatus`, `started_at`/`expires_at` date, `user_id`).
- Produces: `Membership` gains `channel` (nullable, cast to the existing `App\Enums\DonationChannel`) and `provider_reference` (nullable string) columns, consumed by Task 4 (payment flow) and Task 3 (generalized webhooks). `App\Enums\ReferralCreditStatus` (`Available` = `'available'`, `Consumed` = `'consumed'`, with `label()`). `App\Models\ReferralCredit` with `referrer_id`/`referred_user_id` (both `belongsTo User`), `amount` (`decimal:2`), `status` (cast `ReferralCreditStatus`), `membership_id` (nullable `belongsTo Membership`), relations `referrer()`, `referredUser()`, `membership()` — consumed by Task 3 (credit creation) and Task 4 (credit consumption). `User::memberships(): HasMany` and `User::referralCredits(): HasMany` (keyed on `referrer_id`) — consumed by Task 6 (espace membre).

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/ReferralCreditTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Enums\ReferralCreditStatus;
use App\Models\Membership;
use App\Models\ReferralCredit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReferralCreditTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_credit_de_parrainage_a_un_statut_disponible_par_defaut(): void
    {
        $credit = ReferralCredit::factory()->create();

        $this->assertSame(ReferralCreditStatus::Available, $credit->status);
        $this->assertSame('1000.00', $credit->amount);
    }

    public function test_un_credit_appartient_a_un_parrain_et_un_filleul(): void
    {
        $parrain = User::factory()->create();
        $filleul = User::factory()->create();
        $credit = ReferralCredit::factory()->create([
            'referrer_id' => $parrain->id,
            'referred_user_id' => $filleul->id,
        ]);

        $this->assertTrue($credit->referrer->is($parrain));
        $this->assertTrue($credit->referredUser->is($filleul));
    }

    public function test_un_credit_consomme_reference_l_adhesion_qu_il_a_couverte(): void
    {
        $parrain = User::factory()->create();
        $adhesion = Membership::factory()->for($parrain)->create();
        $credit = ReferralCredit::factory()->create([
            'referrer_id' => $parrain->id,
            'status' => ReferralCreditStatus::Consumed,
            'membership_id' => $adhesion->id,
        ]);

        $this->assertTrue($credit->membership->is($adhesion));
    }

    public function test_un_utilisateur_a_plusieurs_adhesions_et_credits_de_parrainage(): void
    {
        $parrain = User::factory()->create();
        Membership::factory()->for($parrain)->count(2)->create();
        ReferralCredit::factory()->create(['referrer_id' => $parrain->id]);

        $this->assertCount(2, $parrain->memberships);
        $this->assertCount(1, $parrain->referralCredits);
    }

    public function test_une_adhesion_a_un_canal_et_une_reference_prestataire(): void
    {
        $adhesion = Membership::factory()->create([
            'channel' => 'mobile_money',
            'provider_reference' => 'CAMPAY-MEMBERSHIP-1',
        ]);

        $this->assertSame(\App\Enums\DonationChannel::MobileMoney, $adhesion->channel);
        $this->assertSame('CAMPAY-MEMBERSHIP-1', $adhesion->provider_reference);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=ReferralCreditTest`
Expected: FAIL — `Class "App\Models\ReferralCredit" not found`.

- [ ] **Step 3: Create the migrations**

Create `database/migrations/2026_08_04_000001_add_payment_columns_to_memberships_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('memberships', function (Blueprint $table) {
            $table->string('channel', 20)->nullable()->after('currency');
            $table->string('provider_reference')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('memberships', function (Blueprint $table) {
            $table->dropColumn(['channel', 'provider_reference']);
        });
    }
};
```

Create `database/migrations/2026_08_04_000002_create_referral_credits_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referral_credits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referrer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('referred_user_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('amount', 12, 2)->default(1000);
            $table->string('status', 20)->default('available');
            $table->foreignId('membership_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_credits');
    }
};
```

Run: `php artisan migrate`
Expected: both migrations run without error.

- [ ] **Step 4: Create the enum**

Create `app/Enums/ReferralCreditStatus.php`:

```php
<?php

namespace App\Enums;

enum ReferralCreditStatus: string
{
    case Available = 'available';
    case Consumed = 'consumed';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Disponible',
            self::Consumed => 'Consommé',
        };
    }
}
```

- [ ] **Step 5: Create the model**

Create `app/Models/ReferralCredit.php`:

```php
<?php

namespace App\Models;

use App\Enums\ReferralCreditStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralCredit extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'status' => ReferralCreditStatus::class,
        ];
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_id');
    }

    public function referredUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_user_id');
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class);
    }
}
```

- [ ] **Step 6: Modify the `Membership` model**

Modify `app/Models/Membership.php` — cast `channel` to the existing `App\Enums\DonationChannel` enum (reused from Phase 3, since the same `mobile_money`/`paypal` values apply here — no new enum needed):

```php
<?php

namespace App\Models;

use App\Enums\DonationChannel;
use App\Enums\MembershipStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Membership extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'channel' => DonationChannel::class,
            'status' => MembershipStatus::class,
            'started_at' => 'date',
            'expires_at' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
```

(`provider_reference` stays an uncast plain string, same as on `Donation`.)

- [ ] **Step 7: Modify the `User` model**

Modify `app/Models/User.php` — add two relations after the existing `referrals()` method:

```php
<?php

namespace App\Models;

use App\Enums\UserRole;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'phone', 'role', 'referred_by',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            $user->referral_code ??= self::generateReferralCode();
        });
    }

    public static function generateReferralCode(): string
    {
        do {
            $code = Str::upper(Str::random(8));
        } while (self::where('referral_code', $code)->exists());

        return $code;
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_by');
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(User::class, 'referred_by');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    public function referralCredits(): HasMany
    {
        return $this->hasMany(ReferralCredit::class, 'referrer_id');
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return in_array($this->role, [UserRole::Admin, UserRole::Editor], true);
    }
}
```

- [ ] **Step 8: Create the factory and update `MembershipFactory`**

Create `database/factories/ReferralCreditFactory.php`:

```php
<?php

namespace Database\Factories;

use App\Enums\ReferralCreditStatus;
use App\Models\ReferralCredit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReferralCredit>
 */
class ReferralCreditFactory extends Factory
{
    public function definition(): array
    {
        return [
            'referrer_id' => User::factory(),
            'referred_user_id' => User::factory(),
            'amount' => 1000,
            'status' => ReferralCreditStatus::Available,
        ];
    }
}
```

Modify `database/factories/MembershipFactory.php` — no change needed to `definition()` (the two new columns are nullable and the existing `Active` default is untouched by this task; `channel`/`provider_reference` can be set explicitly per-test via array overrides as shown in the test above). Confirm the file still reads:

```php
<?php

namespace Database\Factories;

use App\Models\Membership;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Membership>
 */
class MembershipFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => \App\Models\User::factory(),
            'amount' => 5000,
            'status' => \App\Enums\MembershipStatus::Active,
            'started_at' => now(),
            'expires_at' => now()->addYear(),
        ];
    }
}
```

- [ ] **Step 9: Run tests to verify they pass**

Run: `php artisan test --filter=ReferralCreditTest`
Expected: PASS (5 tests).

Run the full suite: `php artisan test`
Expected: all pre-existing tests still PASS alongside the new ones (142 existing + 5 new = 147).

- [ ] **Step 10: Commit**

```bash
git add database/migrations/2026_08_04_000001_add_payment_columns_to_memberships_table.php database/migrations/2026_08_04_000002_create_referral_credits_table.php app/Enums/ReferralCreditStatus.php app/Models/ReferralCredit.php app/Models/User.php database/factories/ReferralCreditFactory.php tests/Feature/ReferralCreditTest.php
git commit -m "feat: modele ReferralCredit et colonnes de paiement sur Membership" -m "Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>"
```

---

### Task 2: Comptes publics — Laravel Breeze, restylé à la charte graphique

**Files:**
- Modify: `composer.json` (via `composer require`)
- Create (via `artisan breeze:install`, then modified): `app/Http/Controllers/Auth/*` (RegisteredUserController, AuthenticatedSessionController, PasswordResetLinkController, NewPasswordController, EmailVerificationPromptController, VerifyEmailController, EmailVerificationNotificationController, ConfirmablePasswordController, PasswordController)
- Create (via `artisan breeze:install`, then modified): `resources/views/auth/login.blade.php`, `resources/views/auth/register.blade.php`, `resources/views/auth/forgot-password.blade.php`, `resources/views/auth/reset-password.blade.php`, `resources/views/auth/verify-email.blade.php`
- Create (via `artisan breeze:install`, then replaced): `resources/views/layouts/guest.blade.php`
- Modify: `routes/web.php`
- Modify: `app/Models/User.php`
- Delete: `resources/views/dashboard.blade.php`, `resources/views/profile/` (directory), `app/Http/Controllers/ProfileController.php`
- Test: `tests/Feature/AuthenticationTest.php`

**Interfaces:**
- Consumes: `App\Models\User` (Task 1's relations not yet needed here).
- Produces: routes named `register`, `login`, `logout`, `password.request`, `password.email`, `password.reset`, `password.store`, `verification.notice`, `verification.send`, `verification.verify`, and `dashboard` (repointed to `/mon-compte`, consumed by Task 6, which replaces its placeholder view). `User implements MustVerifyEmail` — consumed implicitly by the `verified` middleware used in every later task's member-only routes.

- [ ] **Step 1: Install Breeze**

```bash
composer require laravel/breeze --dev
php artisan breeze:install blade --no-interaction
npm install
```

This generates the files listed above under "Files" (auth controllers, auth views, `routes/auth.php`, `resources/views/layouts/guest.blade.php` and `layouts/app.blade.php`, `resources/views/dashboard.blade.php`, `resources/views/profile/*`, `app/Http/Controllers/ProfileController.php`, `app/Http/Requests/ProfileUpdateRequest.php`). It also appends `require __DIR__.'/auth.php';` to `routes/web.php` and may modify `resources/css/app.css`, `vite.config.js`, and `package.json`.

- [ ] **Step 2: Restore the existing Tailwind v4 theme if Breeze overwrote it**

Run: `git diff resources/css/app.css vite.config.js package.json`

If `resources/css/app.css` was overwritten, restore it to exactly:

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

If `vite.config.js` was changed in a way that removed the `tailwindcss()` plugin or the existing `laravel-vite-plugin` config, restore it to:

```js
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
```

If `package.json` gained new dependencies (e.g. `alpinejs`), keep them — Breeze's Blade views use Alpine for the profile-deletion confirmation dialog and similar small interactions. Do not remove anything Breeze added there; only restore `app.css`/`vite.config.js` if they lost the brand theme or the Tailwind/Laravel Vite plugins.

Run: `npm run build`
Expected: build succeeds with no errors.

- [ ] **Step 3: Remove the parts of Breeze's scaffolding this project doesn't use**

Breeze generates a default `/dashboard` landing page and a separate `/profile` page. This project's design puts both membership status and profile editing on a single `/mon-compte` page (Task 6), so Breeze's versions are removed now to avoid dead code:

```bash
rm resources/views/dashboard.blade.php
rm -rf resources/views/profile
rm app/Http/Controllers/ProfileController.php
rm app/Http/Requests/ProfileUpdateRequest.php
```

Modify `routes/web.php` — Breeze appended two blocks near the top or bottom of the file (a `/dashboard` route and a `Route::middleware('auth')->group(...)` block with 3 profile routes). Remove exactly those two blocks. The rest of `routes/web.php` (all existing public routes, the donation routes, the webhook routes) is untouched. After removal, add a placeholder `/mon-compte` route so `route('dashboard')` still resolves (Task 6 will replace the closure with a real controller):

```php
Route::get('/mon-compte', function () {
    return view('member.dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');
```

Place this line where Breeze's removed `/dashboard` route was. Do not create `resources/views/member/dashboard.blade.php` yet — Task 6 creates it. This step only wires the route/name so `verification.notice`'s "already verified" redirect and the login redirect (`route('dashboard')`, referenced inside Breeze's `AuthenticatedSessionController` and `VerifyEmailController`) keep working without modifying those generated controllers.

- [ ] **Step 4: Make `User` verify-able**

Modify `app/Models/User.php` — add the `MustVerifyEmail` contract and trait:

```php
<?php

namespace App\Models;

use App\Enums\UserRole;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable implements FilamentUser, MustVerifyEmail
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'phone', 'role', 'referred_by',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            $user->referral_code ??= self::generateReferralCode();
        });
    }

    public static function generateReferralCode(): string
    {
        do {
            $code = Str::upper(Str::random(8));
        } while (self::where('referral_code', $code)->exists());

        return $code;
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_by');
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(User::class, 'referred_by');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    public function referralCredits(): HasMany
    {
        return $this->hasMany(ReferralCredit::class, 'referrer_id');
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return in_array($this->role, [UserRole::Admin, UserRole::Editor], true);
    }
}
```

- [ ] **Step 5: Add referral code handling to registration**

Modify `app/Http/Controllers/Auth/RegisteredUserController.php` — Breeze generates a `store()` method validating `name`/`email`/`password` and creating the user directly. Replace it to add optional `phone` and `referral_code` fields, looking up the referrer without erroring on an invalid code:

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => ['nullable', 'string', 'max:30'],
            'referral_code' => ['nullable', 'string', 'max:8'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $referrer = $request->filled('referral_code')
            ? User::where('referral_code', strtoupper((string) $request->input('referral_code')))->first()
            : null;

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'referred_by' => $referrer?->id,
            'password' => Hash::make($request->password),
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
```

- [ ] **Step 6: Restyle the guest layout to the charte graphique**

Replace `resources/views/layouts/guest.blade.php` entirely — reuse the existing public header/footer for visual consistency with the rest of the site, wrapping the auth form in a centered card:

```blade
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? \App\Models\Setting::current()->site_name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-brand-soft font-sans text-brand-dark antialiased">
    @include('partials.header')

    <main class="mx-auto flex max-w-md flex-col px-4 py-16">
        <div class="rounded-2xl bg-white p-8 shadow-sm">
            {{ $slot }}
        </div>
    </main>

    @include('partials.footer')
</body>
</html>
```

- [ ] **Step 7: Restyle `auth/register.blade.php`**

Replace `resources/views/auth/register.blade.php` entirely:

```blade
<x-guest-layout>
    <h1 class="text-2xl font-bold text-brand-dark">Créer un compte</h1>

    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-5">
        @csrf

        <div>
            <label for="name" class="block text-sm font-medium text-brand-dark">Nom complet</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name"
                class="mt-1 w-full rounded-lg border-gray-300">
            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="email" class="block text-sm font-medium text-brand-dark">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                class="mt-1 w-full rounded-lg border-gray-300">
            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="phone" class="block text-sm font-medium text-brand-dark">Téléphone (optionnel)</label>
            <input id="phone" type="text" name="phone" value="{{ old('phone') }}" autocomplete="tel"
                class="mt-1 w-full rounded-lg border-gray-300">
            @error('phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="referral_code" class="block text-sm font-medium text-brand-dark">Code de parrainage (optionnel)</label>
            <input id="referral_code" type="text" name="referral_code" value="{{ old('referral_code') }}"
                class="mt-1 w-full rounded-lg border-gray-300" placeholder="Ex. AB12CD34">
            @error('referral_code') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-brand-dark">Mot de passe</label>
            <input id="password" type="password" name="password" required autocomplete="new-password"
                class="mt-1 w-full rounded-lg border-gray-300">
            @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-brand-dark">Confirmer le mot de passe</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                class="mt-1 w-full rounded-lg border-gray-300">
            @error('password_confirmation') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="w-full rounded-full bg-brand-primary px-6 py-3 font-semibold text-white hover:bg-brand-dark">
            S'inscrire
        </button>

        <p class="text-center text-sm text-gray-600">
            Déjà inscrit ? <a href="{{ route('login') }}" class="font-medium text-brand-primary hover:underline">Se connecter</a>
        </p>
    </form>
</x-guest-layout>
```

- [ ] **Step 8: Restyle `auth/login.blade.php`**

Replace `resources/views/auth/login.blade.php` entirely:

```blade
<x-guest-layout>
    <h1 class="text-2xl font-bold text-brand-dark">Connexion</h1>

    @session('status')
        <p class="mt-4 text-sm font-medium text-green-600">{{ $value }}</p>
    @endsession

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-5">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-brand-dark">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                class="mt-1 w-full rounded-lg border-gray-300">
            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-brand-dark">Mot de passe</label>
            <input id="password" type="password" name="password" required autocomplete="current-password"
                class="mt-1 w-full rounded-lg border-gray-300">
            @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="flex items-center gap-2">
            <input id="remember_me" type="checkbox" name="remember">
            <label for="remember_me" class="text-sm text-gray-600">Se souvenir de moi</label>
        </div>

        <button type="submit" class="w-full rounded-full bg-brand-primary px-6 py-3 font-semibold text-white hover:bg-brand-dark">
            Se connecter
        </button>

        <div class="flex flex-col items-center gap-2 text-sm">
            <a href="{{ route('password.request') }}" class="text-brand-primary hover:underline">Mot de passe oublié ?</a>
            <p class="text-gray-600">
                Pas encore de compte ? <a href="{{ route('register') }}" class="font-medium text-brand-primary hover:underline">S'inscrire</a>
            </p>
        </div>
    </form>
</x-guest-layout>
```

- [ ] **Step 9: Restyle `auth/forgot-password.blade.php`, `auth/reset-password.blade.php`, `auth/verify-email.blade.php`**

Replace `resources/views/auth/forgot-password.blade.php` entirely:

```blade
<x-guest-layout>
    <h1 class="text-2xl font-bold text-brand-dark">Mot de passe oublié</h1>
    <p class="mt-2 text-sm text-gray-600">
        Indiquez votre email, nous vous enverrons un lien pour réinitialiser votre mot de passe.
    </p>

    @session('status')
        <p class="mt-4 text-sm font-medium text-green-600">{{ $value }}</p>
    @endsession

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-5">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-brand-dark">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                class="mt-1 w-full rounded-lg border-gray-300">
            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="w-full rounded-full bg-brand-primary px-6 py-3 font-semibold text-white hover:bg-brand-dark">
            Envoyer le lien de réinitialisation
        </button>
    </form>
</x-guest-layout>
```

Replace `resources/views/auth/reset-password.blade.php` entirely:

```blade
<x-guest-layout>
    <h1 class="text-2xl font-bold text-brand-dark">Réinitialiser le mot de passe</h1>

    <form method="POST" action="{{ route('password.store') }}" class="mt-6 space-y-5">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <label for="email" class="block text-sm font-medium text-brand-dark">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus
                class="mt-1 w-full rounded-lg border-gray-300">
            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-brand-dark">Nouveau mot de passe</label>
            <input id="password" type="password" name="password" required autocomplete="new-password"
                class="mt-1 w-full rounded-lg border-gray-300">
            @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-brand-dark">Confirmer le mot de passe</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                class="mt-1 w-full rounded-lg border-gray-300">
            @error('password_confirmation') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="w-full rounded-full bg-brand-primary px-6 py-3 font-semibold text-white hover:bg-brand-dark">
            Réinitialiser le mot de passe
        </button>
    </form>
</x-guest-layout>
```

Replace `resources/views/auth/verify-email.blade.php` entirely:

```blade
<x-guest-layout>
    <h1 class="text-2xl font-bold text-brand-dark">Vérifiez votre email</h1>
    <p class="mt-2 text-sm text-gray-600">
        Merci de votre inscription ! Avant de continuer, merci de cliquer sur le lien que nous venons de vous envoyer par email.
        Si vous ne l'avez pas reçu, nous pouvons vous en renvoyer un.
    </p>

    @session('status')
        @if (session('status') === 'verification-link-sent')
            <p class="mt-4 text-sm font-medium text-green-600">
                Un nouveau lien de vérification a été envoyé à l'adresse fournie lors de l'inscription.
            </p>
        @endif
    @endsession

    <div class="mt-6 flex items-center justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="rounded-full bg-brand-primary px-6 py-3 font-semibold text-white hover:bg-brand-dark">
                Renvoyer l'email de vérification
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-sm text-gray-600 hover:underline">Se déconnecter</button>
        </form>
    </div>
</x-guest-layout>
```

- [ ] **Step 10: Write the test file**

Create `tests/Feature/AuthenticationTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_visiteur_peut_s_inscrire_sans_code_de_parrainage(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'Marie Curie',
            'email' => 'marie@example.com',
            'password' => 'mot-de-passe-solide',
            'password_confirmation' => 'mot-de-passe-solide',
        ]);

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'marie@example.com', 'referred_by' => null]);
        Notification::assertSentTo(User::where('email', 'marie@example.com')->first(), VerifyEmail::class);
    }

    public function test_un_visiteur_peut_s_inscrire_avec_un_code_de_parrainage_valide(): void
    {
        Notification::fake();
        $parrain = User::factory()->create();

        $this->post('/register', [
            'name' => 'Marie Curie',
            'email' => 'marie@example.com',
            'password' => 'mot-de-passe-solide',
            'password_confirmation' => 'mot-de-passe-solide',
            'referral_code' => $parrain->referral_code,
        ]);

        $this->assertDatabaseHas('users', ['email' => 'marie@example.com', 'referred_by' => $parrain->id]);
    }

    public function test_un_code_de_parrainage_invalide_n_empeche_pas_l_inscription(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'Marie Curie',
            'email' => 'marie@example.com',
            'password' => 'mot-de-passe-solide',
            'password_confirmation' => 'mot-de-passe-solide',
            'referral_code' => 'INEXISTANT',
        ]);

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'marie@example.com', 'referred_by' => null]);
    }

    public function test_un_membre_non_verifie_ne_peut_pas_acceder_a_mon_compte(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/mon-compte')->assertRedirect(route('verification.notice'));
    }

    public function test_un_membre_verifie_peut_se_connecter(): void
    {
        $user = User::factory()->create(['password' => bcrypt('mot-de-passe-solide')]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'mot-de-passe-solide',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/mon-compte');
    }
}
```

- [ ] **Step 11: Run tests to verify they pass**

Run: `php artisan test --filter=AuthenticationTest`
Expected: PASS (5 tests).

Run the full suite: `php artisan test`
Expected: all tests pass.

- [ ] **Step 12: Commit**

```bash
git add composer.json composer.lock package.json package-lock.json vite.config.js resources/css/app.css resources/views/layouts/guest.blade.php resources/views/auth resources/js app/Http/Controllers/Auth app/Models/User.php routes/web.php routes/auth.php tests/Feature/AuthenticationTest.php
git commit -m "feat: comptes publics via laravel breeze restyles a la charte exister" -m "Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>"
```

---

### Task 3: Généralisation du paiement — `ConfirmPayment`, webhooks, filet de sécurité, création de crédit

**Files:**
- Create: `app/Actions/ConfirmPayment.php`
- Delete: `app/Actions/ConfirmDonation.php`
- Modify: `app/Http/Controllers/Webhooks/CamPayWebhookController.php`
- Modify: `app/Http/Controllers/Webhooks/PayPalWebhookController.php`
- Modify: `app/Console/Commands/RecheckPendingCamPayDonations.php`
- Test: rename `tests/Feature/DonationReceiptTest.php` content updated in place, `tests/Feature/Webhooks/CamPayWebhookTest.php` updated, `tests/Feature/Webhooks/PayPalWebhookTest.php` updated, `tests/Feature/Console/RecheckPendingCamPayDonationsTest.php` updated, `tests/Feature/MembershipPaymentConfirmationTest.php` (new)

**Interfaces:**
- Consumes: `App\Models\Donation`, `App\Models\Membership` (Task 1), `App\Models\ReferralCredit`/`ReferralCreditStatus` (Task 1), `App\Services\Payments\CamPayGateway`/`PayPalGateway` (Phase 3, unchanged), `App\Mail\DonationReceived` (Phase 3, unchanged).
- Produces: `App\Actions\ConfirmPayment` with `public function handle(Donation|Membership $payment, string $providerStatus): void` — the single choke-point every later task's payment confirmation goes through. `CamPayWebhookController`/`PayPalWebhookController`/`RecheckPendingCamPayDonations` all depend on this exact signature.

- [ ] **Step 1: Write the failing test for `ConfirmPayment`**

Create `tests/Feature/MembershipPaymentConfirmationTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Actions\ConfirmPayment;
use App\Enums\MembershipStatus;
use App\Enums\ReferralCreditStatus;
use App\Models\Membership;
use App\Models\ReferralCredit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MembershipPaymentConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_une_adhesion_confirmee_passe_au_statut_actif(): void
    {
        Mail::fake();
        $adhesion = Membership::factory()->create(['status' => MembershipStatus::Pending]);

        app(ConfirmPayment::class)->handle($adhesion, 'SUCCESSFUL');

        $this->assertSame(MembershipStatus::Active, $adhesion->fresh()->status);
    }

    public function test_une_adhesion_deja_active_n_est_pas_retraitee(): void
    {
        Mail::fake();
        $adhesion = Membership::factory()->create(['status' => MembershipStatus::Active]);
        $expiresAtOriginal = $adhesion->expires_at;

        app(ConfirmPayment::class)->handle($adhesion, 'SUCCESSFUL');

        $this->assertTrue($adhesion->fresh()->expires_at->equalTo($expiresAtOriginal));
        Mail::assertNothingSent();
    }

    public function test_la_premiere_adhesion_active_d_un_filleul_cree_un_credit_pour_le_parrain(): void
    {
        Mail::fake();
        $parrain = User::factory()->create();
        $filleul = User::factory()->create(['referred_by' => $parrain->id]);
        $adhesion = Membership::factory()->for($filleul)->create(['status' => MembershipStatus::Pending]);

        app(ConfirmPayment::class)->handle($adhesion, 'SUCCESSFUL');

        $this->assertDatabaseHas('referral_credits', [
            'referrer_id' => $parrain->id,
            'referred_user_id' => $filleul->id,
            'amount' => '1000.00',
            'status' => ReferralCreditStatus::Available->value,
        ]);
    }

    public function test_un_renouvellement_ne_cree_pas_un_second_credit(): void
    {
        Mail::fake();
        $parrain = User::factory()->create();
        $filleul = User::factory()->create(['referred_by' => $parrain->id]);
        Membership::factory()->for($filleul)->create(['status' => MembershipStatus::Active]);
        $renouvellement = Membership::factory()->for($filleul)->create(['status' => MembershipStatus::Pending]);

        app(ConfirmPayment::class)->handle($renouvellement, 'SUCCESSFUL');

        $this->assertDatabaseCount('referral_credits', 0);
    }

    public function test_une_adhesion_sans_parrain_ne_cree_aucun_credit(): void
    {
        Mail::fake();
        $adhesion = Membership::factory()->create(['status' => MembershipStatus::Pending]);

        app(ConfirmPayment::class)->handle($adhesion, 'SUCCESSFUL');

        $this->assertDatabaseCount('referral_credits', 0);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=MembershipPaymentConfirmationTest`
Expected: FAIL — `Class "App\Actions\ConfirmPayment" not found`.

- [ ] **Step 3: Write `ConfirmPayment`**

Create `app/Actions/ConfirmPayment.php`:

```php
<?php

namespace App\Actions;

use App\Enums\DonationStatus;
use App\Enums\MembershipStatus;
use App\Enums\ReferralCreditStatus;
use App\Mail\DonationReceived;
use App\Models\Donation;
use App\Models\Membership;
use App\Models\ReferralCredit;
use Illuminate\Support\Facades\Mail;

class ConfirmPayment
{
    public function handle(Donation|Membership $payment, string $providerStatus): void
    {
        if ($payment instanceof Donation) {
            $this->confirmDonation($payment, $providerStatus);

            return;
        }

        $this->confirmMembership($payment, $providerStatus);
    }

    private function confirmDonation(Donation $donation, string $providerStatus): void
    {
        if ($donation->status === DonationStatus::Successful) {
            // Déjà confirmé : ne rien refaire (idempotence webhook/filet de sécurité).
            return;
        }

        $newStatus = match ($providerStatus) {
            'SUCCESSFUL' => DonationStatus::Successful,
            'FAILED' => DonationStatus::Failed,
            default => DonationStatus::Pending,
        };

        $donation->status = $newStatus;

        if ($newStatus === DonationStatus::Successful) {
            $donation->paid_at = now();
        }

        $donation->save();

        if ($newStatus === DonationStatus::Successful && $donation->donor_email) {
            Mail::to($donation->donor_email)->send(new DonationReceived($donation));
        }
    }

    private function confirmMembership(Membership $membership, string $providerStatus): void
    {
        if ($membership->status === MembershipStatus::Active) {
            // Déjà confirmée : ne rien refaire (idempotence webhook/filet de sécurité).
            return;
        }

        if ($providerStatus !== 'SUCCESSFUL') {
            // Un échec d'adhésion ne fait rien avancer ; la ligne reste pending
            // et le membre peut retenter le paiement.
            return;
        }

        $isFirstActiveMembership = ! Membership::where('user_id', $membership->user_id)
            ->whereIn('status', [MembershipStatus::Active, MembershipStatus::Expired])
            ->where('id', '!=', $membership->id)
            ->exists();

        $membership->status = MembershipStatus::Active;
        $membership->save();

        if ($isFirstActiveMembership && $membership->user?->referred_by) {
            ReferralCredit::create([
                'referrer_id' => $membership->user->referred_by,
                'referred_user_id' => $membership->user_id,
                'amount' => 1000,
                'status' => ReferralCreditStatus::Available,
            ]);
        }

        // L'email de confirmation d'adhésion est ajouté à la Task 5.
    }
}
```

- [ ] **Step 4: Update the webhook controllers and safety-net command to use `ConfirmPayment`**

Modify `app/Http/Controllers/Webhooks/CamPayWebhookController.php` — it now looks up a `Donation` OR a `Membership` by `provider_reference`:

```php
<?php

namespace App\Http\Controllers\Webhooks;

use App\Actions\ConfirmPayment;
use App\Http\Controllers\Controller;
use App\Models\Donation;
use App\Models\Membership;
use App\Services\Payments\CamPayGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CamPayWebhookController extends Controller
{
    public function __invoke(Request $request, CamPayGateway $campay, ConfirmPayment $confirmPayment): JsonResponse
    {
        $reference = (string) $request->input('reference');

        $payment = Donation::where('provider_reference', $reference)->first()
            ?? Membership::where('provider_reference', $reference)->first();

        if (! $payment) {
            return response()->json(['message' => 'unknown reference'], 404);
        }

        // On ne fait jamais confiance au statut envoyé par le webhook lui-même :
        // on relit toujours le statut réel directement auprès de CamPay.
        $realStatus = $campay->getTransactionStatus($reference);

        $confirmPayment->handle($payment, $realStatus);

        return response()->json(['message' => 'received']);
    }
}
```

Modify `app/Http/Controllers/Webhooks/PayPalWebhookController.php`:

```php
<?php

namespace App\Http\Controllers\Webhooks;

use App\Actions\ConfirmPayment;
use App\Enums\DonationStatus;
use App\Enums\MembershipStatus;
use App\Http\Controllers\Controller;
use App\Models\Donation;
use App\Models\Membership;
use App\Services\Payments\PayPalGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PayPalWebhookController extends Controller
{
    public function __invoke(Request $request, PayPalGateway $paypal, ConfirmPayment $confirmPayment): JsonResponse
    {
        $headers = [
            'paypal-auth-algo' => $request->header('paypal-auth-algo', ''),
            'paypal-cert-url' => $request->header('paypal-cert-url', ''),
            'paypal-transmission-id' => $request->header('paypal-transmission-id', ''),
            'paypal-transmission-sig' => $request->header('paypal-transmission-sig', ''),
            'paypal-transmission-time' => $request->header('paypal-transmission-time', ''),
        ];

        if (! $paypal->verifyWebhookSignature($headers, $request->getContent())) {
            return response()->json(['message' => 'invalid signature'], 403);
        }

        $orderId = (string) $request->input('resource.id');

        $payment = Donation::where('provider_reference', $orderId)->first()
            ?? Membership::where('provider_reference', $orderId)->first();

        if (! $payment) {
            return response()->json(['message' => 'unknown reference'], 404);
        }

        // PayPal livre les webhooks au moins une fois : si ce paiement est déjà confirmé,
        // on ne retente pas la capture (déjà effectuée, PayPal renverrait une erreur
        // ORDER_ALREADY_CAPTURED) — on court-circuite avant tout appel mutant.
        $alreadyConfirmed = $payment instanceof Donation
            ? $payment->status === DonationStatus::Successful
            : $payment->status === MembershipStatus::Active;

        if ($alreadyConfirmed) {
            return response()->json(['message' => 'already confirmed']);
        }

        $status = $paypal->captureOrder($orderId);
        $realStatus = $status === 'COMPLETED' ? 'SUCCESSFUL' : 'FAILED';

        $confirmPayment->handle($payment, $realStatus);

        return response()->json(['message' => 'received']);
    }
}
```

Modify `app/Console/Commands/RecheckPendingCamPayDonations.php` — extend it to also recheck pending `Membership` rows on the `mobile_money` channel:

```php
<?php

namespace App\Console\Commands;

use App\Actions\ConfirmPayment;
use App\Enums\DonationChannel;
use App\Enums\DonationStatus;
use App\Enums\MembershipStatus;
use App\Models\Donation;
use App\Models\Membership;
use App\Services\Payments\CamPayGateway;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class RecheckPendingCamPayDonations extends Command
{
    protected $signature = 'donations:recheck-pending-campay';

    protected $description = "Revérifie auprès de CamPay les dons et adhésions en attente depuis plus de 2 minutes, au cas où le webhook n'est jamais arrivé.";

    public function handle(CamPayGateway $campay, ConfirmPayment $confirmPayment): int
    {
        $donations = Donation::query()
            ->where('channel', DonationChannel::MobileMoney)
            ->where('status', DonationStatus::Pending)
            ->whereNotNull('provider_reference')
            ->where('created_at', '<=', now()->subMinutes(2))
            ->get();

        foreach ($donations as $donation) {
            $this->recheck($campay, $confirmPayment, $donation, $donation->provider_reference, $donation->id, 'don');
        }

        $memberships = Membership::query()
            ->where('channel', DonationChannel::MobileMoney)
            ->where('status', MembershipStatus::Pending)
            ->whereNotNull('provider_reference')
            ->where('created_at', '<=', now()->subMinutes(2))
            ->get();

        foreach ($memberships as $membership) {
            $this->recheck($campay, $confirmPayment, $membership, $membership->provider_reference, $membership->id, 'adhésion');
        }

        return self::SUCCESS;
    }

    private function recheck(CamPayGateway $campay, ConfirmPayment $confirmPayment, Donation|Membership $payment, string $reference, int $id, string $label): void
    {
        try {
            $status = $campay->getTransactionStatus($reference);
            $confirmPayment->handle($payment, $status);
        } catch (Throwable $e) {
            Log::warning("Échec de la revérification CamPay pour un(e) {$label} en attente.", [
                'id' => $id,
                'provider_reference' => $reference,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
```

- [ ] **Step 5: Delete `ConfirmDonation` and update its former consumers' tests**

```bash
rm app/Actions/ConfirmDonation.php
```

Modify `tests/Feature/DonationReceiptTest.php` — replace every `use App\Actions\ConfirmDonation;` with `use App\Actions\ConfirmPayment;` and every `app(ConfirmDonation::class)` with `app(ConfirmPayment::class)`. The file's full corrected content:

```php
<?php

namespace Tests\Feature;

use App\Actions\ConfirmPayment;
use App\Enums\DonationChannel;
use App\Enums\DonationStatus;
use App\Mail\DonationReceived;
use App\Models\Donation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DonationReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_don_confirme_declenche_l_email_de_remerciement_avec_recu(): void
    {
        Mail::fake();

        $don = Donation::factory()->create([
            'status' => DonationStatus::Pending,
            'channel' => DonationChannel::MobileMoney,
            'donor_email' => 'marie@example.com',
        ]);

        app(ConfirmPayment::class)->handle($don, 'SUCCESSFUL');

        Mail::assertSent(DonationReceived::class, function (DonationReceived $mail) use ($don) {
            return $mail->hasTo('marie@example.com')
                && $mail->donation->is($don)
                && count($mail->attachments()) === 1;
        });
    }

    public function test_un_don_deja_confirme_ne_renvoie_pas_un_second_email(): void
    {
        Mail::fake();

        $don = Donation::factory()->create([
            'status' => DonationStatus::Successful,
            'paid_at' => now(),
            'channel' => DonationChannel::MobileMoney,
            'donor_email' => 'marie@example.com',
        ]);

        app(ConfirmPayment::class)->handle($don, 'SUCCESSFUL');

        Mail::assertNothingSent();
    }

    public function test_un_don_echoue_n_envoie_pas_d_email_de_remerciement(): void
    {
        Mail::fake();

        $don = Donation::factory()->create([
            'status' => DonationStatus::Pending,
            'channel' => DonationChannel::MobileMoney,
        ]);

        app(ConfirmPayment::class)->handle($don, 'FAILED');

        Mail::assertNothingSent();
    }

    public function test_le_recu_pdf_est_reellement_joint_hors_mail_fake(): void
    {
        $don = Donation::factory()->create([
            'reference' => 'EXI-TESTPDF01',
            'status' => DonationStatus::Successful,
            'paid_at' => now(),
        ]);

        $mail = new DonationReceived($don);

        $attachments = $mail->attachments();

        $this->assertCount(1, $attachments);
        $this->assertSame('recu-don-EXI-TESTPDF01.pdf', $attachments[0]->as);
        $this->assertSame('application/pdf', $attachments[0]->mime);
    }
}
```

Modify `tests/Feature/Webhooks/CamPayWebhookTest.php` and `tests/Feature/Webhooks/PayPalWebhookTest.php` — no assertions change (they only ever asserted on `Donation` status/behavior, which is unaffected by the generalization), but confirm there is no lingering `use App\Actions\ConfirmDonation;` import in either file (there shouldn't be — those tests only import `Donation`/enums/`Http`, never the action class directly). Run a quick check:

```bash
grep -rn "ConfirmDonation" tests/ app/
```

Expected: no matches anywhere in the codebase after this step.

Modify `tests/Feature/Console/RecheckPendingCamPayDonationsTest.php` — no assertion changes needed either (same reasoning); verify with the same grep above.

- [ ] **Step 6: Run tests to verify they pass**

Run: `php artisan test --filter=MembershipPaymentConfirmationTest`
Expected: PASS (5 tests).

Run: `php artisan test --filter=DonationReceiptTest`
Expected: PASS (4 tests, unchanged from Phase 3).

Run: `php artisan test --filter=CamPayWebhookTest`
Expected: PASS (4 tests, unchanged from Phase 3).

Run: `php artisan test --filter=PayPalWebhookTest`
Expected: PASS (3 tests, unchanged from Phase 3).

Run: `php artisan test --filter=RecheckPendingCamPayDonationsTest`
Expected: PASS (4 tests, unchanged from Phase 3).

Run the full suite: `php artisan test`
Expected: all tests pass.

- [ ] **Step 7: Commit**

```bash
git add app/Actions/ConfirmPayment.php app/Http/Controllers/Webhooks app/Console/Commands/RecheckPendingCamPayDonations.php tests/Feature/DonationReceiptTest.php tests/Feature/MembershipPaymentConfirmationTest.php
git rm app/Actions/ConfirmDonation.php
git commit -m "feat: generalise ConfirmDonation en ConfirmPayment (dons et adhesions)" -m "Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>"
```

---

### Task 4: Paiement d'adhésion — formulaire, consommation de crédit, cycle de vie

**Files:**
- Create: `app/Http/Controllers/MembershipController.php`
- Create: `resources/views/membership/pay.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/MembershipPaymentTest.php`

**Interfaces:**
- Consumes: `App\Actions\ConfirmPayment::handle(Donation|Membership $payment, string $providerStatus): void` (Task 3 — called directly when a referral credit alone fully covers the cotisation, so email dispatch and the paying member's own referral-credit creation stay on the exact same path as a gateway-confirmed payment), `App\Services\Payments\CamPayGateway`/`PayPalGateway`, `App\Models\Membership`, `App\Models\ReferralCredit`/`ReferralCreditStatus` (Task 1), `App\Enums\MembershipStatus`.
- Produces: `GET /mon-compte/adhesion/payer` (`membership.pay.show`), `POST /mon-compte/adhesion/payer` (`membership.pay.store`) — consumed by Task 6's dashboard link.

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/MembershipPaymentTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Enums\MembershipStatus;
use App\Enums\ReferralCreditStatus;
use App\Models\Membership;
use App\Models\ReferralCredit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MembershipPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_formulaire_de_paiement_d_adhesion_s_affiche(): void
    {
        $membre = User::factory()->create();

        $this->actingAs($membre)->get('/mon-compte/adhesion/payer')
            ->assertOk()
            ->assertSee('cotisation');
    }

    public function test_un_visiteur_non_connecte_ne_peut_pas_payer_une_adhesion(): void
    {
        $this->get('/mon-compte/adhesion/payer')->assertRedirect('/login');
    }

    public function test_un_paiement_mobile_money_sans_credit_cree_une_adhesion_pending_et_redirige_vers_campay(): void
    {
        Http::fake([
            '*/api/token/' => Http::response(['token' => 'fake-token'], 200),
            '*/api/get_payment_link/' => Http::response([
                'link' => 'https://demo.campay.net/pay/membership',
                'reference' => 'CAMPAY-MEMBERSHIP-1',
            ], 200),
        ]);

        $membre = User::factory()->create(['phone' => '+237600000000']);

        $response = $this->actingAs($membre)->post('/mon-compte/adhesion/payer', [
            'amount' => 3000,
            'channel' => 'mobile_money',
        ]);

        $response->assertRedirect('https://demo.campay.net/pay/membership');

        $this->assertDatabaseHas('memberships', [
            'user_id' => $membre->id,
            'amount' => '3000.00',
            'currency' => 'XAF',
            'channel' => 'mobile_money',
            'status' => MembershipStatus::Pending->value,
            'provider_reference' => 'CAMPAY-MEMBERSHIP-1',
        ]);
    }

    public function test_un_credit_disponible_couvrant_tout_le_montant_evite_l_appel_au_prestataire(): void
    {
        Http::fake();
        Mail::fake();

        $membre = User::factory()->create();
        ReferralCredit::factory()->create([
            'referrer_id' => $membre->id,
            'amount' => 3000,
            'status' => ReferralCreditStatus::Available,
        ]);

        $response = $this->actingAs($membre)->post('/mon-compte/adhesion/payer', [
            'amount' => 3000,
            'channel' => 'mobile_money',
        ]);

        Http::assertNothingSent();
        $response->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('memberships', [
            'user_id' => $membre->id,
            'status' => MembershipStatus::Active->value,
        ]);
        $this->assertDatabaseHas('referral_credits', [
            'referrer_id' => $membre->id,
            'status' => ReferralCreditStatus::Consumed->value,
        ]);
    }

    public function test_un_credit_partiel_reduit_le_montant_envoye_au_prestataire(): void
    {
        Http::fake([
            '*/api/token/' => Http::response(['token' => 'fake-token'], 200),
            '*/api/get_payment_link/' => Http::response([
                'link' => 'https://demo.campay.net/pay/membership',
                'reference' => 'CAMPAY-MEMBERSHIP-2',
            ], 200),
        ]);

        $membre = User::factory()->create(['phone' => '+237600000000']);
        ReferralCredit::factory()->create([
            'referrer_id' => $membre->id,
            'amount' => 1000,
            'status' => ReferralCreditStatus::Available,
        ]);

        $this->actingAs($membre)->post('/mon-compte/adhesion/payer', [
            'amount' => 3000,
            'channel' => 'mobile_money',
        ]);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'get_payment_link')
                && $request['amount'] === '2000.00';
        });

        $this->assertDatabaseHas('referral_credits', [
            'referrer_id' => $membre->id,
            'status' => ReferralCreditStatus::Consumed->value,
        ]);
    }

    public function test_le_surplus_de_credit_reste_disponible_pour_la_prochaine_fois(): void
    {
        Http::fake();

        $membre = User::factory()->create();
        ReferralCredit::factory()->count(3)->create([
            'referrer_id' => $membre->id,
            'amount' => 1000,
            'status' => ReferralCreditStatus::Available,
        ]);

        $this->actingAs($membre)->post('/mon-compte/adhesion/payer', [
            'amount' => 2000,
            'channel' => 'mobile_money',
        ]);

        $this->assertSame(2, ReferralCredit::where('referrer_id', $membre->id)->where('status', ReferralCreditStatus::Consumed)->count());
        $this->assertSame(1, ReferralCredit::where('referrer_id', $membre->id)->where('status', ReferralCreditStatus::Available)->count());
    }

    public function test_un_credit_disponible_n_est_pas_applique_a_un_paiement_paypal(): void
    {
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'fake-token'], 200),
            '*/v2/checkout/orders' => Http::response([
                'id' => 'ORDER-MEMBERSHIP-1',
                'links' => [
                    ['rel' => 'approve', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=ORDER-MEMBERSHIP-1'],
                ],
            ], 201),
        ]);

        $membre = User::factory()->create();
        ReferralCredit::factory()->create([
            'referrer_id' => $membre->id,
            'amount' => 1000,
            'status' => ReferralCreditStatus::Available,
        ]);

        $response = $this->actingAs($membre)->post('/mon-compte/adhesion/payer', [
            'amount' => 20,
            'channel' => 'paypal',
        ]);

        $response->assertRedirect('https://www.sandbox.paypal.com/checkoutnow?token=ORDER-MEMBERSHIP-1');

        $this->assertDatabaseHas('referral_credits', [
            'referrer_id' => $membre->id,
            'status' => ReferralCreditStatus::Available->value,
        ]);
        $this->assertDatabaseHas('memberships', [
            'user_id' => $membre->id,
            'currency' => 'EUR',
            'amount' => '20.00',
        ]);
    }

    public function test_un_renouvellement_anticipe_prolonge_depuis_la_date_d_expiration_en_cours(): void
    {
        Http::fake();

        $membre = User::factory()->create();
        ReferralCredit::factory()->create([
            'referrer_id' => $membre->id,
            'amount' => 3000,
            'status' => ReferralCreditStatus::Available,
        ]);
        $expirationActuelle = now()->addMonths(3)->startOfDay();
        Membership::factory()->for($membre)->create([
            'status' => MembershipStatus::Active,
            'started_at' => now()->subMonths(9),
            'expires_at' => $expirationActuelle,
        ]);

        $this->actingAs($membre)->post('/mon-compte/adhesion/payer', [
            'amount' => 3000,
            'channel' => 'mobile_money',
        ]);

        $nouvelleAdhesion = Membership::where('status', MembershipStatus::Active)
            ->orderByDesc('id')
            ->first();

        $this->assertTrue($nouvelleAdhesion->started_at->equalTo($expirationActuelle));
        $this->assertTrue($nouvelleAdhesion->expires_at->equalTo($expirationActuelle->copy()->addYear()));
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=MembershipPaymentTest`
Expected: FAIL — route `membership.pay.show`/`.store` don't exist.

- [ ] **Step 3: Write the controller**

Create `app/Http/Controllers/MembershipController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Actions\ConfirmPayment;
use App\Enums\DonationChannel;
use App\Enums\MembershipStatus;
use App\Enums\ReferralCreditStatus;
use App\Models\Membership;
use App\Models\ReferralCredit;
use App\Services\Payments\CamPayGateway;
use App\Services\Payments\PayPalGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MembershipController extends Controller
{
    public function show(): View
    {
        return view('membership.pay');
    }

    public function store(Request $request, CamPayGateway $campay, PayPalGateway $paypal): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'channel' => ['required', 'in:mobile_money,paypal'],
        ]);

        $isPaypal = $data['channel'] === DonationChannel::Paypal->value;
        $currency = $isPaypal ? 'EUR' : 'XAF';

        if (! $isPaypal && $data['amount'] < 500) {
            return back()->withErrors(['amount' => 'Le montant minimum est de 500 XAF.'])->withInput();
        }

        $user = $request->user();

        $creditsConsumed = [];
        $remainderDue = (string) $data['amount'];

        if (! $isPaypal) {
            [$creditsConsumed, $remainderDue] = $this->applyAvailableCredits($user->id, (string) $data['amount']);
        }

        $dates = $this->computeMembershipDates($user->id);

        $membership = Membership::create([
            'user_id' => $user->id,
            'amount' => $data['amount'],
            'currency' => $currency,
            'channel' => $isPaypal ? DonationChannel::Paypal : DonationChannel::MobileMoney,
            'status' => MembershipStatus::Pending,
            'started_at' => $dates['started_at'],
            'expires_at' => $dates['expires_at'],
        ]);

        if (bccomp($remainderDue, '0', 2) <= 0) {
            foreach ($creditsConsumed as $credit) {
                $credit->update(['status' => ReferralCreditStatus::Consumed, 'membership_id' => $membership->id]);
            }

            // Le paiement est entièrement couvert par le crédit : aucun appel prestataire,
            // mais on passe quand même par ConfirmPayment pour que l'email de confirmation et
            // l'éventuelle création d'un crédit pour le PROPRE parrain de ce membre (si cette
            // adhésion est sa toute première) se déclenchent exactement comme pour un paiement
            // confirmé par un prestataire — un seul point de passage, jamais deux chemins distincts.
            app(ConfirmPayment::class)->handle($membership, 'SUCCESSFUL');

            return redirect()->route('dashboard')->with('status', 'Votre adhésion a été activée grâce à votre crédit de parrainage.');
        }

        $reference = 'EXI-ADH-'.strtoupper(Str::random(10));

        if ($isPaypal) {
            try {
                $result = $paypal->createOrder([
                    'amount' => number_format((float) $remainderDue, 2, '.', ''),
                    'currency' => 'EUR',
                    'reference' => $reference,
                    'return_url' => route('dashboard'),
                    'cancel_url' => route('dashboard'),
                ]);
            } catch (\RuntimeException) {
                $membership->delete();

                return back()->withInput()->withErrors([
                    'amount' => 'Le service de paiement PayPal est momentanément indisponible. Merci de réessayer dans quelques instants.',
                ]);
            }

            $membership->update(['provider_reference' => $result['order_id']]);

            return redirect()->away($result['approve_url']);
        }

        [$firstName, $lastName] = $this->splitName($user->name);

        try {
            $result = $campay->getPaymentLink([
                'amount' => $remainderDue,
                'currency' => 'XAF',
                'description' => 'Cotisation Exister',
                'external_reference' => $reference,
                'redirect_url' => route('dashboard'),
                'failure_redirect_url' => route('dashboard'),
                'from' => $user->phone ?? '',
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $user->email,
                'payment_options' => 'MOMO,OM',
            ]);
        } catch (\RuntimeException) {
            $membership->delete();

            return back()->withInput()->withErrors([
                'amount' => 'Le service de paiement CamPay est momentanément indisponible. Merci de réessayer dans quelques instants.',
            ]);
        }

        foreach ($creditsConsumed as $credit) {
            $credit->update(['status' => ReferralCreditStatus::Consumed, 'membership_id' => $membership->id]);
        }

        $membership->update(['provider_reference' => $result['reference']]);

        return redirect()->away($result['link']);
    }

    /**
     * @return array{0: array<int, ReferralCredit>, 1: string}
     */
    private function applyAvailableCredits(int $userId, string $amountDue): array
    {
        $availableCredits = ReferralCredit::where('referrer_id', $userId)
            ->where('status', ReferralCreditStatus::Available)
            ->orderBy('created_at')
            ->get();

        $totalConsumed = '0.00';
        $consumed = [];

        foreach ($availableCredits as $credit) {
            if (bccomp($totalConsumed, $amountDue, 2) >= 0) {
                break;
            }

            $totalConsumed = bcadd($totalConsumed, (string) $credit->amount, 2);
            $consumed[] = $credit;
        }

        $remainder = bccomp($totalConsumed, $amountDue, 2) >= 0
            ? '0.00'
            : bcsub($amountDue, $totalConsumed, 2);

        return [$consumed, $remainder];
    }

    /**
     * @return array{started_at: \Illuminate\Support\Carbon, expires_at: \Illuminate\Support\Carbon}
     */
    private function computeMembershipDates(int $userId): array
    {
        $activeMembership = Membership::where('user_id', $userId)
            ->where('status', MembershipStatus::Active)
            ->where('expires_at', '>=', now()->startOfDay())
            ->orderByDesc('expires_at')
            ->first();

        $startedAt = $activeMembership?->expires_at ?? now();

        return [
            'started_at' => $startedAt,
            'expires_at' => $startedAt->copy()->addYear(),
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function splitName(string $fullName): array
    {
        $parts = explode(' ', trim($fullName), 2);

        return [$parts[0], $parts[1] ?? $parts[0]];
    }
}
```

- [ ] **Step 4: Write the view**

Create `resources/views/membership/pay.blade.php`:

```blade
@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-2xl px-4 py-16">
        <h1 class="text-3xl font-bold text-brand-dark">Payer ma cotisation</h1>
        <p class="mt-2 text-gray-600">Votre cotisation soutient directement les actions d'Exister pour l'année à venir.</p>

        <form method="POST" action="{{ route('membership.pay.store') }}" class="mt-8 space-y-6">
            @csrf

            <div>
                <span class="block text-sm font-medium text-brand-dark">Canal de paiement</span>
                <div class="mt-2 flex gap-4">
                    <label class="flex items-center gap-2">
                        <input type="radio" name="channel" value="mobile_money" checked>
                        Mobile Money
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="radio" name="channel" value="paypal">
                        PayPal
                    </label>
                </div>
            </div>

            <div>
                <span id="montant-label" class="block text-sm font-medium text-brand-dark">Montant (XAF)</span>
                <input type="number" name="amount" id="amount" min="500" value="{{ old('amount') }}" class="mt-3 w-full rounded-lg border-gray-300" placeholder="Montant de la cotisation">
                @error('amount') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="rounded-full bg-brand-primary px-6 py-3 font-semibold text-white hover:bg-brand-dark">
                Continuer vers le paiement
            </button>
        </form>
    </section>

    <script>
        var montantInput = document.getElementById('amount');
        var montantLabel = document.getElementById('montant-label');

        function ajusterMontantSelonCanal() {
            var canalPaypal = document.querySelector('input[name="channel"]:checked').value === 'paypal';

            if (canalPaypal) {
                montantLabel.textContent = 'Montant (EUR)';
                montantInput.min = '1';
            } else {
                montantLabel.textContent = 'Montant (XAF)';
                montantInput.min = '500';
            }
        }

        document.querySelectorAll('input[name="channel"]').forEach(function (radio) {
            radio.addEventListener('change', ajusterMontantSelonCanal);
        });

        ajusterMontantSelonCanal();
    </script>
@endsection
```

- [ ] **Step 5: Wire the routes**

Modify `routes/web.php` — add `use App\Http\Controllers\MembershipController;` alongside the other controller imports at the top of the file, and add near the donation routes:

```php
Route::get('/mon-compte/adhesion/payer', [MembershipController::class, 'show'])
    ->middleware(['auth', 'verified'])
    ->name('membership.pay.show');
Route::post('/mon-compte/adhesion/payer', [MembershipController::class, 'store'])
    ->middleware(['auth', 'verified'])
    ->name('membership.pay.store');
```

- [ ] **Step 6: Run tests to verify they pass**

Run: `php artisan test --filter=MembershipPaymentTest`
Expected: PASS (8 tests).

Run the full suite: `php artisan test`
Expected: all tests pass.

- [ ] **Step 7: Commit**

```bash
git add app/Http/Controllers/MembershipController.php resources/views/membership routes/web.php tests/Feature/MembershipPaymentTest.php
git commit -m "feat: paiement de cotisation avec consommation du credit de parrainage" -m "Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>"
```

---

### Task 5: Email de confirmation d'adhésion

**Files:**
- Create: `app/Mail/MembershipConfirmed.php`
- Create: `resources/views/emails/membership-confirmed.blade.php`
- Modify: `app/Actions/ConfirmPayment.php`
- Test: `tests/Feature/MembershipPaymentConfirmationTest.php` (extend)

**Interfaces:**
- Consumes: `App\Actions\ConfirmPayment::confirmMembership()` (private method modified in place — no external signature change to `handle()`).
- Produces: `App\Mail\MembershipConfirmed` (constructed with a `Membership`), sent to the membership's user's email whenever `ConfirmPayment` transitions a `Membership` to `Active` for the first time.

- [ ] **Step 1: Write the failing test**

Modify `tests/Feature/MembershipPaymentConfirmationTest.php` — add:

```php
    public function test_une_adhesion_confirmee_envoie_un_email_de_confirmation(): void
    {
        Mail::fake();
        $membre = User::factory()->create();
        $adhesion = Membership::factory()->for($membre)->create(['status' => MembershipStatus::Pending]);

        app(ConfirmPayment::class)->handle($adhesion, 'SUCCESSFUL');

        Mail::assertSent(\App\Mail\MembershipConfirmed::class, function (\App\Mail\MembershipConfirmed $mail) use ($adhesion, $membre) {
            return $mail->hasTo($membre->email) && $mail->membership->is($adhesion);
        });
    }

    public function test_une_adhesion_deja_active_n_envoie_pas_un_second_email(): void
    {
        Mail::fake();
        $adhesion = Membership::factory()->create(['status' => MembershipStatus::Active]);

        app(ConfirmPayment::class)->handle($adhesion, 'SUCCESSFUL');

        Mail::assertNothingSent();
    }
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=test_une_adhesion_confirmee_envoie_un_email_de_confirmation`
Expected: FAIL — `Class "App\Mail\MembershipConfirmed" not found`.

- [ ] **Step 3: Write the Mailable**

Run: `php artisan make:mail MembershipConfirmed`

Replace the content of `app/Mail/MembershipConfirmed.php`:

```php
<?php

namespace App\Mail;

use App\Models\Membership;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MembershipConfirmed extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Membership $membership)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Votre adhésion Exister est confirmée');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.membership-confirmed');
    }
}
```

- [ ] **Step 4: Write the view**

Create `resources/views/emails/membership-confirmed.blade.php`:

```blade
<x-mail::message>
# Merci pour votre adhésion, {{ $membership->user->name }} !

Votre cotisation de **{{ number_format((float) $membership->amount, 0, ',', ' ') }} {{ $membership->currency }}** a bien été reçue.

Votre adhésion est active jusqu'au **{{ $membership->expires_at->format('d/m/Y') }}**.

Merci pour votre engagement,<br>
{{ config('app.name') }}
</x-mail::message>
```

- [ ] **Step 5: Wire the email dispatch into `ConfirmPayment`**

Modify `app/Actions/ConfirmPayment.php` — replace the `confirmMembership` private method:

```php
    private function confirmMembership(Membership $membership, string $providerStatus): void
    {
        if ($membership->status === MembershipStatus::Active) {
            // Déjà confirmée : ne rien refaire (idempotence webhook/filet de sécurité).
            return;
        }

        if ($providerStatus !== 'SUCCESSFUL') {
            // Un échec d'adhésion ne fait rien avancer ; la ligne reste pending
            // et le membre peut retenter le paiement.
            return;
        }

        $isFirstActiveMembership = ! Membership::where('user_id', $membership->user_id)
            ->whereIn('status', [MembershipStatus::Active, MembershipStatus::Expired])
            ->where('id', '!=', $membership->id)
            ->exists();

        $membership->status = MembershipStatus::Active;
        $membership->save();

        if ($isFirstActiveMembership && $membership->user?->referred_by) {
            ReferralCredit::create([
                'referrer_id' => $membership->user->referred_by,
                'referred_user_id' => $membership->user_id,
                'amount' => 1000,
                'status' => ReferralCreditStatus::Available,
            ]);
        }

        if ($membership->user?->email) {
            Mail::to($membership->user->email)->send(new MembershipConfirmed($membership));
        }
    }
```

Add `use App\Mail\MembershipConfirmed;` to the file's `use` block, alongside the existing `use App\Mail\DonationReceived;`.

- [ ] **Step 6: Run tests to verify they pass**

Run: `php artisan test --filter=MembershipPaymentConfirmationTest`
Expected: PASS (7 tests).

Run the full suite: `php artisan test`
Expected: all tests pass.

- [ ] **Step 7: Commit**

```bash
git add app/Mail/MembershipConfirmed.php resources/views/emails/membership-confirmed.blade.php app/Actions/ConfirmPayment.php tests/Feature/MembershipPaymentConfirmationTest.php
git commit -m "feat: email de confirmation d adhesion" -m "Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>"
```

---

### Task 6: Espace membre — `/mon-compte`

**Files:**
- Create: `app/Http/Controllers/MemberDashboardController.php`
- Create: `resources/views/member/dashboard.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/MemberDashboardTest.php`

**Interfaces:**
- Consumes: `User::memberships()`, `User::referralCredits()`, `User::referrals()` (Task 1), `App\Models\Donation` (Phase 3, unchanged — queried by `donor_email`).
- Produces: `GET /mon-compte` (route name `dashboard`, replacing Task 2's placeholder closure), `PATCH /mon-compte/profil` (`member.profile.update`).

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/MemberDashboardTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Enums\MembershipStatus;
use App\Enums\ReferralCreditStatus;
use App\Models\Donation;
use App\Models\Membership;
use App\Models\ReferralCredit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_visiteur_non_connecte_est_redirige_vers_la_connexion(): void
    {
        $this->get('/mon-compte')->assertRedirect('/login');
    }

    public function test_le_tableau_de_bord_affiche_l_absence_d_adhesion(): void
    {
        $membre = User::factory()->create();

        $this->actingAs($membre)->get('/mon-compte')
            ->assertOk()
            ->assertSee('pas encore d\'adhésion active');
    }

    public function test_le_tableau_de_bord_affiche_l_adhesion_active(): void
    {
        $membre = User::factory()->create();
        Membership::factory()->for($membre)->create([
            'status' => MembershipStatus::Active,
            'expires_at' => now()->addMonths(6),
        ]);

        $this->actingAs($membre)->get('/mon-compte')
            ->assertOk()
            ->assertSee('adhésion');
    }

    public function test_le_tableau_de_bord_affiche_une_adhesion_expiree_comme_expiree(): void
    {
        $membre = User::factory()->create();
        Membership::factory()->for($membre)->create([
            'status' => MembershipStatus::Active,
            'expires_at' => now()->subMonth(),
        ]);

        $this->actingAs($membre)->get('/mon-compte')
            ->assertOk()
            ->assertSee('a expiré le');
    }

    public function test_le_tableau_de_bord_affiche_le_code_de_parrainage_et_les_filleuls(): void
    {
        $membre = User::factory()->create();
        $filleul = User::factory()->create(['referred_by' => $membre->id, 'name' => 'Jean Dupont']);

        $this->actingAs($membre)->get('/mon-compte')
            ->assertOk()
            ->assertSee($membre->referral_code)
            ->assertSee('Jean Dupont');
    }

    public function test_le_tableau_de_bord_affiche_le_solde_de_credit_disponible(): void
    {
        $membre = User::factory()->create();
        ReferralCredit::factory()->create(['referrer_id' => $membre->id, 'amount' => 1000, 'status' => ReferralCreditStatus::Available]);
        ReferralCredit::factory()->create(['referrer_id' => $membre->id, 'amount' => 1000, 'status' => ReferralCreditStatus::Available]);
        ReferralCredit::factory()->create(['referrer_id' => $membre->id, 'amount' => 1000, 'status' => ReferralCreditStatus::Consumed]);

        $this->actingAs($membre)->get('/mon-compte')
            ->assertOk()
            ->assertSee('2 000 XAF');
    }

    public function test_le_tableau_de_bord_affiche_l_historique_de_dons_par_email(): void
    {
        $membre = User::factory()->create(['email' => 'marie@example.com']);
        Donation::factory()->create(['donor_email' => 'marie@example.com', 'amount' => 5000]);
        Donation::factory()->create(['donor_email' => 'quelqu-un-d-autre@example.com', 'amount' => 9999]);

        $response = $this->actingAs($membre)->get('/mon-compte');

        $response->assertOk()->assertSee('5 000');
        $response->assertDontSee('9 999');
    }

    public function test_un_membre_peut_modifier_son_profil(): void
    {
        $membre = User::factory()->create(['name' => 'Ancien Nom']);

        $response = $this->actingAs($membre)->patch('/mon-compte/profil', [
            'name' => 'Nouveau Nom',
            'email' => $membre->email,
            'phone' => '+237611111111',
        ]);

        $response->assertRedirect('/mon-compte');
        $this->assertSame('Nouveau Nom', $membre->fresh()->name);
        $this->assertSame('+237611111111', $membre->fresh()->phone);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=MemberDashboardTest`
Expected: FAIL — placeholder `/mon-compte` view from Task 2 doesn't contain any of the expected content.

- [ ] **Step 3: Write the controller**

Create `app/Http/Controllers/MemberDashboardController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Enums\ReferralCreditStatus;
use App\Models\Donation;
use App\Models\Membership;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberDashboardController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        $currentMembership = Membership::where('user_id', $user->id)
            ->where('status', \App\Enums\MembershipStatus::Active)
            ->orderByDesc('expires_at')
            ->first();

        $availableCredit = $user->referralCredits()
            ->where('status', ReferralCreditStatus::Available)
            ->get()
            ->reduce(fn (string $total, $credit) => bcadd($total, (string) $credit->amount, 2), '0.00');

        $donations = Donation::where('donor_email', $user->email)
            ->orderByDesc('created_at')
            ->get();

        return view('member.dashboard', [
            'user' => $user,
            'currentMembership' => $currentMembership,
            'referrals' => $user->referrals()->orderByDesc('created_at')->get(),
            'availableCredit' => $availableCredit,
            'donations' => $donations,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'confirmed', 'min:8'],
        ]);

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->phone = $data['phone'] ?? null;

        if (! empty($data['password'])) {
            $user->password = bcrypt($data['password']);
        }

        $user->save();

        return redirect()->route('dashboard')->with('status', 'Profil mis à jour.');
    }
}
```

- [ ] **Step 4: Write the view**

Create `resources/views/member/dashboard.blade.php`:

```blade
@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-4xl px-4 py-16">
        <h1 class="text-3xl font-bold text-brand-dark">Mon compte</h1>

        @session('status')
            <p class="mt-4 rounded-lg bg-green-50 px-4 py-3 text-sm font-medium text-green-700">{{ $value }}</p>
        @endsession

        <div class="mt-8 grid gap-8 md:grid-cols-2">
            <div class="rounded-2xl border border-gray-200 p-6">
                <h2 class="text-lg font-semibold text-brand-dark">Adhésion</h2>
                @if ($currentMembership && $currentMembership->expires_at->greaterThanOrEqualTo(today()))
                    <p class="mt-2 text-gray-600">
                        Adhésion active jusqu'au <strong>{{ $currentMembership->expires_at->format('d/m/Y') }}</strong>.
                    </p>
                @elseif ($currentMembership)
                    <p class="mt-2 text-gray-600">
                        Votre adhésion a expiré le <strong>{{ $currentMembership->expires_at->format('d/m/Y') }}</strong>.
                    </p>
                @else
                    <p class="mt-2 text-gray-600">Vous n'avez pas encore d'adhésion active.</p>
                @endif
                <a href="{{ route('membership.pay.show') }}" class="mt-4 inline-block rounded-full bg-brand-primary px-5 py-2 text-sm font-semibold text-white hover:bg-brand-dark">
                    Payer / renouveler mon adhésion
                </a>
            </div>

            <div class="rounded-2xl border border-gray-200 p-6">
                <h2 class="text-lg font-semibold text-brand-dark">Parrainage</h2>
                <p class="mt-2 text-gray-600">
                    Votre code : <strong class="text-brand-primary">{{ $user->referral_code }}</strong>
                </p>
                <p class="mt-1 text-gray-600">
                    Crédit disponible : <strong>{{ number_format((float) $availableCredit, 0, ',', ' ') }} XAF</strong>
                </p>
                <h3 class="mt-4 text-sm font-medium text-brand-dark">Vos filleuls</h3>
                @forelse ($referrals as $filleul)
                    <p class="text-sm text-gray-600">{{ $filleul->name }} — inscrit le {{ $filleul->created_at->format('d/m/Y') }}</p>
                @empty
                    <p class="text-sm text-gray-500">Aucun filleul inscrit pour l'instant.</p>
                @endforelse
            </div>

            <div class="rounded-2xl border border-gray-200 p-6 md:col-span-2">
                <h2 class="text-lg font-semibold text-brand-dark">Historique de dons</h2>
                @forelse ($donations as $don)
                    <p class="text-sm text-gray-600">
                        {{ $don->created_at->format('d/m/Y') }} — {{ number_format((float) $don->amount, 0, ',', ' ') }} {{ $don->currency }}
                        ({{ $don->status->label() }})
                    </p>
                @empty
                    <p class="text-sm text-gray-500">Aucun don associé à cette adresse email.</p>
                @endforelse
            </div>

            <div class="rounded-2xl border border-gray-200 p-6 md:col-span-2">
                <h2 class="text-lg font-semibold text-brand-dark">Profil</h2>
                <form method="POST" action="{{ route('member.profile.update') }}" class="mt-4 space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label class="block text-sm font-medium text-brand-dark">Nom complet</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" class="mt-1 w-full rounded-lg border-gray-300">
                        @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-brand-dark">Email</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" class="mt-1 w-full rounded-lg border-gray-300">
                        @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-brand-dark">Téléphone</label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="mt-1 w-full rounded-lg border-gray-300">
                        @error('phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-brand-dark">Nouveau mot de passe (optionnel)</label>
                        <input type="password" name="password" class="mt-1 w-full rounded-lg border-gray-300">
                        @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-brand-dark">Confirmer le nouveau mot de passe</label>
                        <input type="password" name="password_confirmation" class="mt-1 w-full rounded-lg border-gray-300">
                    </div>

                    <button type="submit" class="rounded-full bg-brand-primary px-6 py-3 font-semibold text-white hover:bg-brand-dark">
                        Enregistrer
                    </button>
                </form>
            </div>
        </div>
    </section>
@endsection
```

- [ ] **Step 5: Wire the routes**

Modify `routes/web.php` — add `use App\Http\Controllers\MemberDashboardController;` alongside the other controller imports at the top of the file, and replace the placeholder `/mon-compte` closure added in Task 2:

```php
Route::get('/mon-compte', [MemberDashboardController::class, 'show'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');
Route::patch('/mon-compte/profil', [MemberDashboardController::class, 'updateProfile'])
    ->middleware(['auth', 'verified'])
    ->name('member.profile.update');
```

- [ ] **Step 6: Run tests to verify they pass**

Run: `php artisan test --filter=MemberDashboardTest`
Expected: PASS (8 tests).

Run the full suite: `php artisan test`
Expected: all tests pass.

- [ ] **Step 7: Commit**

```bash
git add app/Http/Controllers/MemberDashboardController.php resources/views/member routes/web.php tests/Feature/MemberDashboardTest.php
git commit -m "feat: espace membre (adhesion, parrainage, dons, profil)" -m "Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>"
```

---

### Task 7: Resource admin Filament `Membership`

**Files:**
- Create: `app/Filament/Resources/Memberships/*` (generated then customized)
- Test: `tests/Feature/AdminResourcesTest.php` (extend)

**Interfaces:**
- Consumes: `App\Models\Membership` (Task 1), `App\Enums\MembershipStatus`.

- [ ] **Step 1: Write the failing test**

Modify `tests/Feature/AdminResourcesTest.php` — add `/admin/memberships` to the `engagementIndexPages` provider:

```php
    public static function engagementIndexPages(): array
    {
        return [
            ['/admin/donations'],
            ['/admin/donation-pledges'],
            ['/admin/memberships'],
            ['/admin/volunteers'],
            ['/admin/newsletter-subscribers'],
            ['/admin/contact-messages'],
        ];
    }
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=AdminResourcesTest`
Expected: FAIL — `/admin/memberships` doesn't exist (404).

- [ ] **Step 3: Generate and customize the resource**

Run: `php artisan make:filament-resource Membership --generate`

Modify the generated `app/Filament/Resources/Memberships/MembershipResource.php`:

```php
<?php

namespace App\Filament\Resources\Memberships;

use App\Filament\Resources\Memberships\Pages\CreateMembership;
use App\Filament\Resources\Memberships\Pages\EditMembership;
use App\Filament\Resources\Memberships\Pages\ListMemberships;
use App\Filament\Resources\Memberships\Schemas\MembershipForm;
use App\Filament\Resources\Memberships\Tables\MembershipsTable;
use App\Models\Membership;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class MembershipResource extends Resource
{
    protected static ?string $model = Membership::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|\UnitEnum|null $navigationGroup = 'Engagement';

    protected static ?int $navigationSort = 17;

    protected static ?string $modelLabel = 'Adhésion';

    protected static ?string $pluralModelLabel = 'Adhésions';

    public static function form(Schema $schema): Schema
    {
        return MembershipForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MembershipsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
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
            'index' => ListMemberships::route('/'),
            'create' => CreateMembership::route('/create'),
            'edit' => EditMembership::route('/{record}/edit'),
        ];
    }
}
```

Modify the generated `Schemas/MembershipForm.php` — read-only display (no manual creation is possible per `canCreate(): false`, but Filament still requires the schema class to exist):

```php
<?php

namespace App\Filament\Resources\Memberships\Schemas;

use App\Enums\DonationChannel;
use App\Enums\MembershipStatus;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class MembershipForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('user.name')->label('Membre')->disabled(),
            TextInput::make('amount')->label('Montant')->disabled(),
            TextInput::make('currency')->label('Devise')->disabled(),
            TextInput::make('channel')->label('Canal')
                ->formatStateUsing(fn (?DonationChannel $state) => $state?->label())
                ->disabled(),
            TextInput::make('status')->label('Statut')
                ->formatStateUsing(fn (MembershipStatus $state) => $state->label())
                ->disabled(),
        ]);
    }
}
```

Modify the generated `Tables/MembershipsTable.php`:

```php
<?php

namespace App\Filament\Resources\Memberships\Tables;

use App\Enums\DonationChannel;
use App\Enums\MembershipStatus;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MembershipsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')->label('Membre')->searchable(),
                TextColumn::make('amount')->label('Montant')->numeric(),
                TextColumn::make('currency')->label('Devise'),
                TextColumn::make('channel')->label('Canal')
                    ->formatStateUsing(fn (?DonationChannel $state) => $state?->label()),
                TextColumn::make('status')->label('Statut')
                    ->formatStateUsing(fn (MembershipStatus $state) => $state->label())
                    ->badge()
                    ->color(fn (MembershipStatus $state) => match ($state) {
                        MembershipStatus::Active => 'success',
                        MembershipStatus::Pending => 'warning',
                        MembershipStatus::Expired => 'gray',
                    }),
                TextColumn::make('started_at')->label('Début')->date('d/m/Y'),
                TextColumn::make('expires_at')->label('Expire le')->date('d/m/Y'),
            ]);
    }
}
```

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test --filter=AdminResourcesTest`
Expected: PASS (all cases, including `/admin/memberships`).

Run the full suite: `php artisan test`
Expected: all tests pass.

Run: `./vendor/bin/pint --dirty`
Expected: passes clean.

- [ ] **Step 5: Commit**

```bash
git add app/Filament/Resources/Memberships tests/Feature/AdminResourcesTest.php
git commit -m "feat: resource admin adhesions en lecture seule" -m "Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>"
```

---

### Task 8: Resource admin Filament `ReferralCredit`

**Files:**
- Create: `app/Filament/Resources/ReferralCredits/*` (generated then customized)
- Test: `tests/Feature/AdminResourcesTest.php` (extend)

**Interfaces:**
- Consumes: `App\Models\ReferralCredit` (Task 1), `App\Enums\ReferralCreditStatus`.

- [ ] **Step 1: Write the failing test**

Modify `tests/Feature/AdminResourcesTest.php` — add `/admin/referral-credits`:

```php
    public static function engagementIndexPages(): array
    {
        return [
            ['/admin/donations'],
            ['/admin/donation-pledges'],
            ['/admin/memberships'],
            ['/admin/referral-credits'],
            ['/admin/volunteers'],
            ['/admin/newsletter-subscribers'],
            ['/admin/contact-messages'],
        ];
    }
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=AdminResourcesTest`
Expected: FAIL — `/admin/referral-credits` doesn't exist (404).

- [ ] **Step 3: Generate and customize the resource**

Run: `php artisan make:filament-resource ReferralCredit --generate`

Modify the generated `app/Filament/Resources/ReferralCredits/ReferralCreditResource.php`:

```php
<?php

namespace App\Filament\Resources\ReferralCredits;

use App\Filament\Resources\ReferralCredits\Pages\CreateReferralCredit;
use App\Filament\Resources\ReferralCredits\Pages\EditReferralCredit;
use App\Filament\Resources\ReferralCredits\Pages\ListReferralCredits;
use App\Filament\Resources\ReferralCredits\Schemas\ReferralCreditForm;
use App\Filament\Resources\ReferralCredits\Tables\ReferralCreditsTable;
use App\Models\ReferralCredit;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ReferralCreditResource extends Resource
{
    protected static ?string $model = ReferralCredit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static string|\UnitEnum|null $navigationGroup = 'Engagement';

    protected static ?int $navigationSort = 18;

    protected static ?string $modelLabel = 'Crédit de parrainage';

    protected static ?string $pluralModelLabel = 'Crédits de parrainage';

    public static function form(Schema $schema): Schema
    {
        return ReferralCreditForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ReferralCreditsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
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
            'index' => ListReferralCredits::route('/'),
            'create' => CreateReferralCredit::route('/create'),
            'edit' => EditReferralCredit::route('/{record}/edit'),
        ];
    }
}
```

Modify the generated `Schemas/ReferralCreditForm.php`:

```php
<?php

namespace App\Filament\Resources\ReferralCredits\Schemas;

use App\Enums\ReferralCreditStatus;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ReferralCreditForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('referrer.name')->label('Parrain')->disabled(),
            TextInput::make('referredUser.name')->label('Filleul')->disabled(),
            TextInput::make('amount')->label('Montant')->disabled(),
            TextInput::make('status')->label('Statut')
                ->formatStateUsing(fn (ReferralCreditStatus $state) => $state->label())
                ->disabled(),
        ]);
    }
}
```

Modify the generated `Tables/ReferralCreditsTable.php`:

```php
<?php

namespace App\Filament\Resources\ReferralCredits\Tables;

use App\Enums\ReferralCreditStatus;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ReferralCreditsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('referrer.name')->label('Parrain')->searchable(),
                TextColumn::make('referredUser.name')->label('Filleul')->searchable(),
                TextColumn::make('amount')->label('Montant')->numeric(),
                TextColumn::make('status')->label('Statut')
                    ->formatStateUsing(fn (ReferralCreditStatus $state) => $state->label())
                    ->badge()
                    ->color(fn (ReferralCreditStatus $state) => match ($state) {
                        ReferralCreditStatus::Available => 'success',
                        ReferralCreditStatus::Consumed => 'gray',
                    }),
                TextColumn::make('membership_id')->label('Adhésion couverte'),
                TextColumn::make('created_at')->label('Créé le')->date('d/m/Y'),
            ]);
    }
}
```

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test --filter=AdminResourcesTest`
Expected: PASS (all cases, including `/admin/referral-credits`).

Run the full suite: `php artisan test`
Expected: all tests pass.

Run: `./vendor/bin/pint --dirty`
Expected: passes clean.

- [ ] **Step 5: Commit**

```bash
git add app/Filament/Resources/ReferralCredits tests/Feature/AdminResourcesTest.php
git commit -m "feat: resource admin credits de parrainage en lecture seule" -m "Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>"
```

---

### Task 9: `UserResource` — colonne statut d'adhésion

**Files:**
- Modify: `app/Filament/Resources/Users/Tables/UsersTable.php`
- Test: `tests/Feature/AdminResourcesTest.php` (implicitly covered — add a targeted test)

**Interfaces:**
- Consumes: `App\Models\User::memberships()` (Task 1), `App\Enums\MembershipStatus`.

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/UserMembershipColumnTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Enums\MembershipStatus;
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

        Livewire::test(\App\Filament\Resources\Users\Pages\ListUsers::class)
            ->assertSee('Marie Curie')
            ->assertSee('Active');
    }

    public function test_la_liste_des_utilisateurs_affiche_aucune_adhesion_pour_un_non_membre(): void
    {
        User::factory()->create(['name' => 'Jean Dupont']);

        Livewire::test(\App\Filament\Resources\Users\Pages\ListUsers::class)
            ->assertSee('Jean Dupont')
            ->assertSee('Aucune');
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=UserMembershipColumnTest`
Expected: FAIL — the "Active"/"Aucune" text isn't in the table yet.

- [ ] **Step 3: Add the column**

Modify `app/Filament/Resources/Users/Tables/UsersTable.php`:

```php
<?php

namespace App\Filament\Resources\Users\Tables;

use App\Enums\MembershipStatus;
use App\Enums\UserRole;
use App\Models\Membership;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nom')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),
                TextColumn::make('role')
                    ->label('Rôle')
                    ->formatStateUsing(fn (UserRole $state) => $state->label())
                    ->badge(),
                TextColumn::make('referral_code')
                    ->label('Code parrainage'),
                TextColumn::make('membership_status')
                    ->label('Adhésion')
                    ->state(function ($record) {
                        $membership = Membership::where('user_id', $record->id)
                            ->where('status', MembershipStatus::Active)
                            ->orderByDesc('expires_at')
                            ->first();

                        return $membership ? $membership->status->label() : 'Aucune';
                    })
                    ->badge()
                    ->color(fn (string $state) => $state === 'Aucune' ? 'gray' : 'success'),
                TextColumn::make('created_at')
                    ->label('Créé le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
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

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test --filter=UserMembershipColumnTest`
Expected: PASS (2 tests).

Run the full suite: `php artisan test`
Expected: all tests pass.

Run: `./vendor/bin/pint --dirty`
Expected: passes clean.

- [ ] **Step 5: Commit**

```bash
git add app/Filament/Resources/Users/Tables/UsersTable.php tests/Feature/UserMembershipColumnTest.php
git commit -m "feat: colonne statut d adhesion sur la liste des utilisateurs" -m "Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>"
```

---

## Auto-revue (faite à la rédaction)

- **Couverture de la spec** : les 8 sections sont couvertes — Task 2 (comptes publics + charte graphique), Task 1+4 (adhésion, cycle de vie, montants/minimums identiques à Donation), Task 1+3+4 (parrainage actif : registre `ReferralCredit`, création à la première adhésion active, consommation FIFO plafonnée, report du surplus), Task 6 (espace membre, 4 blocs), Task 7+8+9 (administration Filament), Task 3 (sécurité des paiements généralisée, webhooks, filet de sécurité). Le seul renvoi hors périmètre (bénévolat, newsletter, lien fort `Donation.user_id`) est explicitement noté comme tel dans la spec et n'a pas de tâche ici — c'est intentionnel.
- **Placeholders** : aucun — chaque étape contient le code exact. La seule zone intrinsèquement non-déterministe est l'installation de Breeze elle-même (Task 2, Étape 1), qui génère des fichiers via une commande officielle plutôt que d'être copiée à la main ; toutes les personnalisations qui suivent (vues, contrôleur, layout) sont données intégralement.
- **Cohérence des types** : `App\Actions\ConfirmPayment::handle(Donation|Membership $payment, string $providerStatus): void` a la même signature partout où il est appelé (Task 3 : webhooks CamPay/PayPal, filet de sécurité ; Task 5 : email de confirmation ajouté dans la même méthode). `ReferralCreditStatus`/`MembershipStatus` sont utilisés avec les mêmes noms de cas dans les migrations (valeurs string), le modèle (cast enum) et les vues Filament (`formatStateUsing`) d'un bout à l'autre.
- **Point d'attention pour l'exécution** : la Task 2 (installation Breeze) est plus procédurale que les autres tâches TDD strictes de ce plan, car `artisan breeze:install` est un générateur, pas un test à écrire d'abord. L'implémenteur doit vérifier activement (via `git diff`) que l'installation n'a pas silencieusement cassé la configuration Tailwind v4 CSS-first existante avant de continuer — l'étape 2 de cette tâche le couvre explicitement.
- **Corrections faites pendant cette auto-revue** (avant présentation à l'utilisateur, donc non listées comme dette technique) :
  - Migrations de la Task 1 initialement datées avant celles de la Phase 3 (`2026_08_02_...` vs `2026_08_03_...` déjà utilisé) — renommées `2026_08_04_...` pour garantir un ordre chronologique correct.
  - `computeMembershipDates()` comparait `expires_at` (colonne `date`, minuit) à `now()` (horodatage incluant l'heure courante) — une adhésion expirant aujourd'hui même aurait été traitée comme déjà expirée selon l'heure du jour. Corrigé en comparant à `now()->startOfDay()`.
  - Le tableau de bord affichait « Adhésion active jusqu'au X » dès que `status = Active`, sans jamais vérifier si `expires_at` était déjà dépassée (aucune commande de ce plan ne fait passer le statut à `Expired` automatiquement) — corrigé pour comparer `expires_at` à `today()` et afficher « a expiré le » le cas échéant ; test dédié ajouté.
  - `Membership.channel` était initialement un simple string sans cast, incohérent avec `Donation.channel` (casté en `DonationChannel` partout ailleurs dans le projet) — corrigé pour réutiliser le même enum, avec mise à jour de tous les points d'écriture/lecture concernés (contrôleur, commande planifiée, ressources Filament).
  - Le chemin « crédit couvrant tout le montant » de la Task 4 mettait à jour `Membership.status` directement, court-circuitant `ConfirmPayment` — ce qui aurait silencieusement empêché l'envoi de l'email de confirmation et la création d'un crédit pour le PROPRE parrain du membre payeur (si cette adhésion était sa toute première). Corrigé pour toujours passer par `ConfirmPayment::handle()`, même quand aucun appel prestataire n'est nécessaire — un seul chemin de confirmation, sans exception.
  - Test de consommation partielle de crédit (Task 4) attendait `'2000'` en sortie de `bcsub(..., scale: 2)`, qui renvoie toujours `'2000.00'` — assertion corrigée pour correspondre au comportement réel de l'implémentation.
  - Les routes ajoutées en Tasks 4 et 6 référençaient les contrôleurs par nom pleinement qualifié inline, alors que `routes/web.php` utilise systématiquement des imports `use` en tête de fichier — corrigé pour suivre la convention existante.
