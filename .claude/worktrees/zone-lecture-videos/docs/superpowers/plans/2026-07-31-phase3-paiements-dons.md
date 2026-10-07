# Phase 3 — Paiements réels pour les dons — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace the Phase 2 "coming soon" `/faire-un-don` page with a real donation flow, processing payments through CamPay (mobile money, XAF) first, then PayPal (one-time + recurring subscriptions, EUR), with a security model that never trusts a webhook's own payload — every payment confirmation is re-verified server-to-server before a `Donation` is marked successful.

**Architecture:** Two small gateway service classes (`App\Services\Payments\CamPayGateway`, `App\Services\Payments\PayPalGateway`) wrap each provider's HTTP API via Laravel's `Http` facade — no heavy SDK dependency. A new `DonationPledge` model represents a recurring commitment; each actual charge (one-time or recurring) is still a `Donation` row, optionally linked back to its pledge. Webhooks trigger a mandatory server-side re-verification call before any `Donation` is updated; a scheduled safety-net command re-checks any `Donation` stuck in `pending` in case a webhook never arrives.

**Tech Stack:** Laravel 12, `Http` facade (no provider SDK), `barryvdh/laravel-dompdf` for PDF receipts, Laravel's task scheduler (`routes/console.php`), PHPUnit feature tests with `Http::fake()`.

## Global Constraints

- Spec reference: `docs/superpowers/specs/2026-07-31-phase3-paiements-dons-design.md`.
- **CamPay is the real, previously-used provider** (confirmed via the old site's `dons.php`, which redirected to a `campay.net` link) — not Monetbil. CamPay API contract, verified from the official `CamPay/campay-python-sdk` source:
  - Base URL: `https://demo.campay.net` (sandbox) / `https://www.campay.net` (production) — configurable, never hardcoded to one environment.
  - Token: `POST {base}/api/token/` with JSON `{"username": "...", "password": "..."}` → `{"token": "..."}`. All later calls send header `Authorization: Token <token>`. Fetch a fresh token per server call — no caching (acceptable at this NGO's donation volume).
  - Payment link: `POST {base}/api/get_payment_link/` with JSON `{amount, currency, description, external_reference, redirect_url, failure_redirect_url, from, first_name, last_name, email, payment_options}` → `{"link": "...", "reference": "..."}`.
  - Status check: `GET {base}/api/transaction/{reference}/` with the same `Authorization` header → JSON including `"status"` (`PENDING` | `SUCCESSFUL` | `FAILED`).
- **Never trust a webhook's own payload for payment status** — CamPay's webhook is not documented with a signature scheme, so a webhook only ever triggers a server-side `GET /api/transaction/{reference}/` re-check using our own credentials before any `Donation` write. PayPal webhooks ARE verified via PayPal's own `/v1/notifications/verify-webhook-signature` endpoint (PayPal does document and support this).
- PayPal API (verified via developer.paypal.com docs):
  - OAuth2 token: `POST https://api-m.sandbox.paypal.com/v1/oauth2/token` (sandbox) / `https://api-m.paypal.com/v1/oauth2/token` (production), HTTP Basic Auth with `client_id:client_secret`, body `grant_type=client_credentials` → `{"access_token": "...", ...}`.
  - Orders (one-time): `POST /v2/checkout/orders` (intent `CAPTURE`) → response includes an `id` and a `links` array containing an `approve` HATEOAS link (the URL to redirect the donor to). After donor approval, capture via `POST /v2/checkout/orders/{id}/capture`.
  - Webhook verification: `POST /v1/notifications/verify-webhook-signature` with the raw webhook payload + PayPal-supplied headers + your Webhook ID + an OAuth2 token → `{"verification_status": "SUCCESS"}`.
- Money is never a float outside a `number_format()`/display call — `Donation.amount` and `DonationPledge.amount` are `decimal:2` casts throughout; comparisons/arithmetic in PHP use `bcadd`/string comparison where precision matters, matching the pattern already established in `App\Models\Project::collectedAmount()` and `App\Support\OrganizationStats`.
- French UI strings throughout the public donation form and emails.
- Commit messages: French, `feat:`/`fix:`/`test:` prefix, ending with `Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>` — **use two separate `-m` flags** (`git commit -m "subject" -m "Co-Authored-By: ..."`), not a heredoc: heredocs have repeatedly and silently dropped the trailer in this environment.
- Webhook routes are excluded from CSRF verification (they're server-to-server, not browser form submissions) and are the only routes in this plan that need that exclusion.
- Every new class gets tests using `Http::fake()` to simulate the provider's HTTP responses — real business logic (status transitions, idempotency, email dispatch) is exercised against faked HTTP, never against real CamPay/PayPal servers.
- Idempotency: any handler that can run more than once for the same `Donation` (webhook retry, safety-net re-check, monthly reminder) must check the current state before acting — a `Donation` already `successful` must not re-send a receipt email or re-process on a second confirmation.
- Out of scope for this plan: `/devenir-benevole` real form (Phase 4), member accounts/pledges tied to a `User`, i18n, RGPD data retention policy (Phase 5).

---

### Task 1: Data model — `DonationPledge`, `Donation` additions, enums

**Files:**
- Create: `database/migrations/2026_08_03_000001_create_donation_pledges_table.php`
- Create: `database/migrations/2026_08_03_000002_add_pledge_columns_to_donations_table.php`
- Create: `app/Enums/DonationPledgeStatus.php`
- Create: `app/Models/DonationPledge.php`
- Modify: `app/Models/Donation.php`
- Create: `database/factories/DonationPledgeFactory.php`
- Modify: `database/factories/DonationFactory.php`
- Test: `tests/Feature/DonationPledgeTest.php`

**Interfaces:**
- Consumes: existing `App\Models\Donation` (`reference`, `donor_name/email/phone`, `amount`, `currency`, `channel` cast to `App\Enums\DonationChannel`, `status` cast to `App\Enums\DonationStatus`, `project_id`, `paid_at`, `payload`), existing `App\Models\Project`.
- Produces: `App\Enums\DonationPledgeStatus` (`Active` = `'active'`, `Cancelled` = `'cancelled'`, with `label()`); `App\Models\DonationPledge` with fields `donor_name`, `donor_email`, `donor_phone`, `amount` (`decimal:2`), `currency`, `channel` (cast `App\Enums\DonationChannel`), `project_id` (nullable, `belongsTo Project`), `status` (cast `DonationPledgeStatus`), `paypal_subscription_id` (nullable string), `next_reminder_at` (nullable date), relation `donations(): HasMany` (→ `Donation`); `Donation` gains `donation_pledge_id` (nullable, `belongsTo DonationPledge` via method `pledge()`) and `provider_reference` (nullable string) — both consumed by every later task.

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/DonationPledgeTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Enums\DonationChannel;
use App\Enums\DonationPledgeStatus;
use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Models\DonationPledge;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonationPledgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_engagement_a_un_statut_actif_par_defaut(): void
    {
        $engagement = DonationPledge::factory()->create();

        $this->assertSame(DonationPledgeStatus::Active, $engagement->status);
    }

    public function test_un_engagement_peut_etre_lie_a_un_projet(): void
    {
        $projet = Project::factory()->create();
        $engagement = DonationPledge::factory()->for($projet)->create();

        $this->assertTrue($engagement->project->is($projet));
    }

    public function test_un_engagement_a_plusieurs_dons(): void
    {
        $engagement = DonationPledge::factory()->create();
        Donation::factory()->for($engagement, 'pledge')->count(2)->create();

        $this->assertCount(2, $engagement->donations);
    }

    public function test_un_don_peut_reference_un_engagement_et_une_reference_prestataire(): void
    {
        $engagement = DonationPledge::factory()->create();
        $don = Donation::factory()->for($engagement, 'pledge')->create([
            'provider_reference' => 'CP-abc123',
            'status' => DonationStatus::Successful,
            'channel' => DonationChannel::MobileMoney,
        ]);

        $this->assertTrue($don->pledge->is($engagement));
        $this->assertSame('CP-abc123', $don->provider_reference);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=DonationPledgeTest`
Expected: FAIL — `Class "App\Models\DonationPledge" not found`.

- [ ] **Step 3: Create the migrations**

Run: `php artisan make:migration create_donation_pledges_table` and rename the generated file to `database/migrations/2026_08_03_000001_create_donation_pledges_table.php` (or edit the auto-generated timestamped file directly — the exact filename only matters for ordering, which `2026_08_03_000001` guarantees is after every Phase 1/2 migration).

Content:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donation_pledges', function (Blueprint $table) {
            $table->id();
            $table->string('donor_name')->nullable();
            $table->string('donor_email')->nullable();
            $table->string('donor_phone', 30)->nullable();
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3)->default('XAF');
            $table->string('channel', 20);
            $table->string('status', 20)->default('active');
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('paypal_subscription_id')->nullable();
            $table->date('next_reminder_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donation_pledges');
    }
};
```

Run: `php artisan make:migration add_pledge_columns_to_donations_table --table=donations` and rename to `database/migrations/2026_08_03_000002_add_pledge_columns_to_donations_table.php`.

Content:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donations', function (Blueprint $table) {
            $table->foreignId('donation_pledge_id')->nullable()->after('project_id')->constrained('donation_pledges')->nullOnDelete();
            $table->string('provider_reference')->nullable()->after('reference');
        });
    }

    public function down(): void
    {
        Schema::table('donations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('donation_pledge_id');
            $table->dropColumn('provider_reference');
        });
    }
};
```

Run: `php artisan migrate`
Expected: both migrations run without error.

- [ ] **Step 4: Create the enum**

Create `app/Enums/DonationPledgeStatus.php`:

```php
<?php

namespace App\Enums;

enum DonationPledgeStatus: string
{
    case Active = 'active';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Actif',
            self::Cancelled => 'Annulé',
        };
    }
}
```

- [ ] **Step 5: Create the model**

Create `app/Models/DonationPledge.php`:

```php
<?php

namespace App\Models;

use App\Enums\DonationChannel;
use App\Enums\DonationPledgeStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DonationPledge extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'channel' => DonationChannel::class,
            'status' => DonationPledgeStatus::class,
            'next_reminder_at' => 'date',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class, 'donation_pledge_id');
    }
}
```

- [ ] **Step 6: Modify the `Donation` model**

Modify `app/Models/Donation.php` — add the `pledge()` relation:

```php
<?php

namespace App\Models;

use App\Enums\DonationChannel;
use App\Enums\DonationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Donation extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'channel' => DonationChannel::class,
            'status' => DonationStatus::class,
            'paid_at' => 'datetime',
            'payload' => 'array',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function pledge(): BelongsTo
    {
        return $this->belongsTo(DonationPledge::class, 'donation_pledge_id');
    }
}
```

- [ ] **Step 7: Create the factory and update `DonationFactory`**

Run: `php artisan make:factory DonationPledgeFactory --model=DonationPledge`

Content of `database/factories/DonationPledgeFactory.php`:

```php
<?php

namespace Database\Factories;

use App\Enums\DonationChannel;
use App\Enums\DonationPledgeStatus;
use App\Models\DonationPledge;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DonationPledge>
 */
class DonationPledgeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'donor_name' => fake()->name(),
            'donor_email' => fake()->safeEmail(),
            'donor_phone' => fake()->phoneNumber(),
            'amount' => fake()->randomElement([1000, 5000, 10000]),
            'currency' => 'XAF',
            'channel' => DonationChannel::MobileMoney,
            'status' => DonationPledgeStatus::Active,
            'next_reminder_at' => now()->addMonthNoOverflow(),
        ];
    }
}
```

Modify `database/factories/DonationFactory.php` — add a `for($pledge, 'pledge')` compatible factory relationship by ensuring `donation_pledge_id` isn't required (it's nullable, so no factory change is strictly needed, but confirm `provider_reference` isn't required either — it's nullable too). No changes needed to the `definition()` body itself; the factory already supports `->for($engagement, 'pledge')` via Laravel's magic relationship-name resolution against the `pledge()` method added in Step 6.

- [ ] **Step 8: Run tests to verify they pass**

Run: `php artisan test --filter=DonationPledgeTest`
Expected: PASS (4 tests).

Run the full suite: `php artisan test`
Expected: all pre-existing tests still PASS alongside the new ones.

- [ ] **Step 9: Commit**

```bash
git add database/migrations/2026_08_03_000001_create_donation_pledges_table.php database/migrations/2026_08_03_000002_add_pledge_columns_to_donations_table.php app/Enums/DonationPledgeStatus.php app/Models/DonationPledge.php app/Models/Donation.php database/factories/DonationPledgeFactory.php tests/Feature/DonationPledgeTest.php
git commit -m "feat: modele DonationPledge et colonnes de suivi sur Donation" -m "Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>"
```

---

### Task 2: `CamPayGateway` service (token, payment link, status check)

**Files:**
- Create: `app/Services/Payments/CamPayGateway.php`
- Modify: `config/services.php`
- Modify: `.env.example`
- Test: `tests/Feature/Services/CamPayGatewayTest.php`

**Interfaces:**
- Consumes: `config('services.campay.username')`, `config('services.campay.password')`, `config('services.campay.base_url')` (env-backed, defaults to the sandbox URL).
- Produces: `App\Services\Payments\CamPayGateway` with three public methods relied on by later tasks: `getPaymentLink(array $data): array` (accepts `amount`, `currency`, `description`, `external_reference`, `redirect_url`, `failure_redirect_url`, `from`, `first_name`, `last_name`, `email`, `payment_options`; returns `['link' => string, 'reference' => string]` on success, throws `RuntimeException` on failure) and `getTransactionStatus(string $reference): string` (returns one of `'PENDING'|'SUCCESSFUL'|'FAILED'`).

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Services/CamPayGatewayTest.php`:

```php
<?php

namespace Tests\Feature\Services;

use App\Services\Payments\CamPayGateway;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CamPayGatewayTest extends TestCase
{
    public function test_getPaymentLink_retourne_le_lien_et_la_reference(): void
    {
        Http::fake([
            '*/api/token/' => Http::response(['token' => 'fake-token-123'], 200),
            '*/api/get_payment_link/' => Http::response([
                'link' => 'https://demo.campay.net/pay/abc123',
                'reference' => 'CAMPAY-REF-1',
            ], 200),
        ]);

        $gateway = app(CamPayGateway::class);

        $result = $gateway->getPaymentLink([
            'amount' => '5000',
            'currency' => 'XAF',
            'description' => 'Don Exister',
            'external_reference' => 'EXI-00000001',
            'redirect_url' => 'https://exister-org.com/dons/retour',
            'failure_redirect_url' => 'https://exister-org.com/dons/retour',
            'from' => '+237600000000',
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'email' => 'jean@example.com',
            'payment_options' => 'MOMO,OM',
        ]);

        $this->assertSame('https://demo.campay.net/pay/abc123', $result['link']);
        $this->assertSame('CAMPAY-REF-1', $result['reference']);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://demo.campay.net/api/token/'
                && $request['username'] === config('services.campay.username');
        });

        Http::assertSent(function ($request) {
            return $request->url() === 'https://demo.campay.net/api/get_payment_link/'
                && $request->hasHeader('Authorization', 'Token fake-token-123')
                && $request['amount'] === '5000';
        });
    }

    public function test_getTransactionStatus_retourne_le_statut(): void
    {
        Http::fake([
            '*/api/token/' => Http::response(['token' => 'fake-token-123'], 200),
            '*/api/transaction/*' => Http::response(['status' => 'SUCCESSFUL'], 200),
        ]);

        $gateway = app(CamPayGateway::class);

        $this->assertSame('SUCCESSFUL', $gateway->getTransactionStatus('CAMPAY-REF-1'));

        Http::assertSent(function ($request) {
            return $request->url() === 'https://demo.campay.net/api/transaction/CAMPAY-REF-1/'
                && $request->hasHeader('Authorization', 'Token fake-token-123');
        });
    }

    public function test_getPaymentLink_leve_une_exception_si_le_jeton_echoue(): void
    {
        Http::fake([
            '*/api/token/' => Http::response(['detail' => 'invalid credentials'], 401),
        ]);

        $gateway = app(CamPayGateway::class);

        $this->expectException(\RuntimeException::class);

        $gateway->getPaymentLink([
            'amount' => '5000',
            'currency' => 'XAF',
            'description' => 'Don',
            'external_reference' => 'EXI-1',
            'redirect_url' => 'https://example.com',
            'failure_redirect_url' => 'https://example.com',
            'from' => '+237600000000',
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'email' => 'jean@example.com',
            'payment_options' => 'MOMO,OM',
        ]);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=CamPayGatewayTest`
Expected: FAIL — `Class "App\Services\Payments\CamPayGateway" not found`.

- [ ] **Step 3: Add CamPay config**

Modify `config/services.php` — add before the closing `];`:

```php
    'campay' => [
        'base_url' => env('CAMPAY_BASE_URL', 'https://demo.campay.net'),
        'username' => env('CAMPAY_USERNAME'),
        'password' => env('CAMPAY_PASSWORD'),
    ],
```

Modify `.env.example` — append at the end:

```
CAMPAY_BASE_URL=https://demo.campay.net
CAMPAY_USERNAME=
CAMPAY_PASSWORD=
```

- [ ] **Step 4: Write the gateway class**

Create `app/Services/Payments/CamPayGateway.php`:

```php
<?php

namespace App\Services\Payments;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class CamPayGateway
{
    public function __construct(
        private readonly string $baseUrl = '',
        private readonly string $username = '',
        private readonly string $password = '',
    ) {
        $this->baseUrl = $baseUrl ?: (string) config('services.campay.base_url');
        $this->username = $username ?: (string) config('services.campay.username');
        $this->password = $password ?: (string) config('services.campay.password');
    }

    /**
     * @param  array{amount: string, currency: string, description: string, external_reference: string, redirect_url: string, failure_redirect_url: string, from: string, first_name: string, last_name: string, email: string, payment_options: string}  $data
     * @return array{link: string, reference: string}
     */
    public function getPaymentLink(array $data): array
    {
        $token = $this->fetchToken();

        $response = Http::withToken($token, 'Token')
            ->post("{$this->baseUrl}/api/get_payment_link/", $data);

        if (! $response->successful() || ! $response->json('link')) {
            throw new RuntimeException('CamPay getPaymentLink a échoué: '.$response->body());
        }

        return [
            'link' => (string) $response->json('link'),
            'reference' => (string) $response->json('reference'),
        ];
    }

    public function getTransactionStatus(string $reference): string
    {
        $token = $this->fetchToken();

        $response = Http::withToken($token, 'Token')
            ->get("{$this->baseUrl}/api/transaction/{$reference}/");

        if (! $response->successful()) {
            throw new RuntimeException('CamPay getTransactionStatus a échoué: '.$response->body());
        }

        return (string) $response->json('status');
    }

    private function fetchToken(): string
    {
        $response = Http::post("{$this->baseUrl}/api/token/", [
            'username' => $this->username,
            'password' => $this->password,
        ]);

        if (! $response->successful() || ! $response->json('token')) {
            throw new RuntimeException('CamPay authentification échouée: '.$response->body());
        }

        return (string) $response->json('token');
    }
}
```

Note: `Http::withToken($token, 'Token')` sends header `Authorization: Token <token>` (Laravel's `withToken(token, type)` signature — the second argument is the auth scheme prefix, here `'Token'` instead of the default `'Bearer'`), matching CamPay's exact expected header format confirmed from the SDK.

- [ ] **Step 5: Run tests to verify they pass**

Run: `php artisan test --filter=CamPayGatewayTest`
Expected: PASS (3 tests).

- [ ] **Step 6: Commit**

```bash
git add app/Services/Payments/CamPayGateway.php config/services.php .env.example tests/Feature/Services/CamPayGatewayTest.php
git commit -m "feat: service CamPayGateway (jeton, lien de paiement, statut)" -m "Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>"
```

---

### Task 3: Formulaire public de don (CamPay) + page de retour

**Files:**
- Create: `app/Http/Controllers/DonationController.php`
- Create: `resources/views/donations/create.blade.php`
- Create: `resources/views/donations/return.blade.php`
- Modify: `app/Http/Controllers/PageController.php` (remove the `donate()` action — replaced by `DonationController`)
- Modify: `routes/web.php`
- Test: `tests/Feature/Public/DonationTest.php`

**Interfaces:**
- Consumes: `App\Services\Payments\CamPayGateway::getPaymentLink()` (Task 2), `App\Models\Donation`, `App\Models\DonationPledge`, `App\Enums\DonationChannel`, `App\Enums\DonationPledgeStatus`, `App\Models\Project` (for the optional project picker).
- Produces: `GET /faire-un-don` (`donate.show`), `POST /faire-un-don` (`donate.store`), `GET /dons/retour` (`donate.return`) — route names consumed by Task 8 (PayPal reuses the same form/routes).

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Public/DonationTest.php`:

```php
<?php

namespace Tests\Feature\Public;

use App\Enums\DonationChannel;
use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Models\DonationPledge;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DonationTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_formulaire_de_don_s_affiche(): void
    {
        $this->get('/faire-un-don')
            ->assertOk()
            ->assertSee('Faire un don')
            ->assertSee('Mobile Money');
    }

    public function test_un_don_ponctuel_campay_cree_une_donation_pending_et_redirige_vers_campay(): void
    {
        Http::fake([
            '*/api/token/' => Http::response(['token' => 'fake-token'], 200),
            '*/api/get_payment_link/' => Http::response([
                'link' => 'https://demo.campay.net/pay/xyz',
                'reference' => 'CAMPAY-REF-9',
            ], 200),
        ]);

        $projet = Project::factory()->create(['is_published' => true]);

        $response = $this->post('/faire-un-don', [
            'donor_name' => 'Marie Curie',
            'donor_email' => 'marie@example.com',
            'donor_phone' => '+237600000000',
            'amount' => 5000,
            'channel' => DonationChannel::MobileMoney->value,
            'frequency' => 'once',
            'project_id' => $projet->id,
        ]);

        $response->assertRedirect('https://demo.campay.net/pay/xyz');

        $this->assertDatabaseHas('donations', [
            'donor_name' => 'Marie Curie',
            'amount' => '5000.00',
            'status' => DonationStatus::Pending->value,
            'channel' => DonationChannel::MobileMoney->value,
            'provider_reference' => 'CAMPAY-REF-9',
            'project_id' => $projet->id,
        ]);
    }

    public function test_un_don_mensuel_campay_cree_aussi_un_engagement(): void
    {
        Http::fake([
            '*/api/token/' => Http::response(['token' => 'fake-token'], 200),
            '*/api/get_payment_link/' => Http::response([
                'link' => 'https://demo.campay.net/pay/xyz',
                'reference' => 'CAMPAY-REF-10',
            ], 200),
        ]);

        $this->post('/faire-un-don', [
            'donor_name' => 'Marie Curie',
            'donor_email' => 'marie@example.com',
            'donor_phone' => '+237600000000',
            'amount' => 5000,
            'channel' => DonationChannel::MobileMoney->value,
            'frequency' => 'monthly',
        ]);

        $this->assertDatabaseCount('donation_pledges', 1);
        $engagement = DonationPledge::first();
        $this->assertSame('5000.00', $engagement->amount);
        $this->assertNotNull($engagement->next_reminder_at);

        $don = Donation::first();
        $this->assertTrue($don->pledge->is($engagement));
    }

    public function test_le_montant_minimum_est_valide(): void
    {
        $this->post('/faire-un-don', [
            'donor_name' => 'Marie Curie',
            'donor_email' => 'marie@example.com',
            'donor_phone' => '+237600000000',
            'amount' => 100,
            'channel' => DonationChannel::MobileMoney->value,
            'frequency' => 'once',
        ])->assertSessionHasErrors('amount');
    }

    public function test_la_page_de_retour_s_affiche(): void
    {
        $this->get('/dons/retour')->assertOk()->assertSee('confirmation');
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=DonationTest`
Expected: FAIL — route `donate.store` doesn't exist yet (still the Phase 2 coming-soon closure).

- [ ] **Step 3: Write the controller**

Create `app/Http/Controllers/DonationController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Enums\DonationChannel;
use App\Enums\DonationPledgeStatus;
use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Models\DonationPledge;
use App\Models\Project;
use App\Services\Payments\CamPayGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DonationController extends Controller
{
    public function show(): View
    {
        return view('donations.create', [
            'projects' => Project::published()->orderBy('title')->get(),
        ]);
    }

    public function store(Request $request, CamPayGateway $campay): RedirectResponse
    {
        $data = $request->validate([
            'donor_name' => ['required', 'string', 'max:255'],
            'donor_email' => ['required', 'email', 'max:255'],
            'donor_phone' => ['required', 'string', 'max:30'],
            'amount' => ['required', 'numeric', 'min:500'],
            'channel' => ['required', 'in:mobile_money'],
            'frequency' => ['required', 'in:once,monthly'],
            'project_id' => ['nullable', 'exists:projects,id'],
        ]);

        $reference = 'EXI-'.strtoupper(Str::random(10));

        $pledge = null;
        if ($data['frequency'] === 'monthly') {
            $pledge = DonationPledge::create([
                'donor_name' => $data['donor_name'],
                'donor_email' => $data['donor_email'],
                'donor_phone' => $data['donor_phone'],
                'amount' => $data['amount'],
                'currency' => 'XAF',
                'channel' => DonationChannel::MobileMoney,
                'status' => DonationPledgeStatus::Active,
                'project_id' => $data['project_id'] ?? null,
                'next_reminder_at' => now()->addMonthNoOverflow(),
            ]);
        }

        $donation = Donation::create([
            'reference' => $reference,
            'donor_name' => $data['donor_name'],
            'donor_email' => $data['donor_email'],
            'donor_phone' => $data['donor_phone'],
            'amount' => $data['amount'],
            'currency' => 'XAF',
            'channel' => DonationChannel::MobileMoney,
            'status' => DonationStatus::Pending,
            'project_id' => $data['project_id'] ?? null,
            'donation_pledge_id' => $pledge?->id,
        ]);

        [$firstName, $lastName] = $this->splitName($data['donor_name']);

        $result = $campay->getPaymentLink([
            'amount' => (string) $data['amount'],
            'currency' => 'XAF',
            'description' => 'Don Exister',
            'external_reference' => $reference,
            'redirect_url' => route('donate.return'),
            'failure_redirect_url' => route('donate.return'),
            'from' => $data['donor_phone'],
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $data['donor_email'],
            'payment_options' => 'MOMO,OM',
        ]);

        $donation->update(['provider_reference' => $result['reference']]);

        return redirect()->away($result['link']);
    }

    public function returned(): View
    {
        return view('donations.return');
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

- [ ] **Step 4: Write the views**

Create `resources/views/donations/create.blade.php`:

```blade
@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-2xl px-4 py-16">
        <h1 class="text-3xl font-bold text-brand-dark">Faire un don</h1>
        <p class="mt-2 text-gray-600">Chaque contribution aide directement les orphelinats que nous accompagnons.</p>

        <form method="POST" action="{{ route('donate.store') }}" class="mt-8 space-y-6">
            @csrf

            <div>
                <label class="block text-sm font-medium text-brand-dark">Projet à soutenir (optionnel)</label>
                <select name="project_id" class="mt-1 w-full rounded-lg border-gray-300">
                    <option value="">Don général</option>
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}" @selected(old('project_id') == $project->id)>{{ $project->title }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <span class="block text-sm font-medium text-brand-dark">Canal de paiement</span>
                <div class="mt-2 flex gap-4">
                    <label class="flex items-center gap-2">
                        <input type="radio" name="channel" value="mobile_money" checked>
                        Mobile Money
                    </label>
                </div>
            </div>

            <div>
                <span class="block text-sm font-medium text-brand-dark">Montant (XAF)</span>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach ([1000, 5000, 10000, 25000] as $suggestion)
                        <button type="button" class="montant-suggere rounded-full border border-brand-primary px-4 py-1 text-sm text-brand-primary" data-montant="{{ $suggestion }}">
                            {{ number_format($suggestion, 0, ',', ' ') }} XAF
                        </button>
                    @endforeach
                </div>
                <input type="number" name="amount" id="amount" min="500" value="{{ old('amount') }}" class="mt-3 w-full rounded-lg border-gray-300" placeholder="Montant personnalisé">
                @error('amount') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <span class="block text-sm font-medium text-brand-dark">Fréquence</span>
                <div class="mt-2 flex gap-4">
                    <label class="flex items-center gap-2">
                        <input type="radio" name="frequency" value="once" checked>
                        Ponctuel
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="radio" name="frequency" value="monthly">
                        Tous les mois
                    </label>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-brand-dark">Nom complet</label>
                <input type="text" name="donor_name" value="{{ old('donor_name') }}" class="mt-1 w-full rounded-lg border-gray-300">
                @error('donor_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-brand-dark">Email</label>
                <input type="email" name="donor_email" value="{{ old('donor_email') }}" class="mt-1 w-full rounded-lg border-gray-300">
                @error('donor_email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-brand-dark">Téléphone mobile money</label>
                <input type="text" name="donor_phone" value="{{ old('donor_phone') }}" class="mt-1 w-full rounded-lg border-gray-300" placeholder="+237...">
                @error('donor_phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="rounded-full bg-brand-primary px-6 py-3 font-semibold text-white hover:bg-brand-dark">
                Continuer vers le paiement
            </button>
        </form>
    </section>

    <script>
        document.querySelectorAll('.montant-suggere').forEach(function (bouton) {
            bouton.addEventListener('click', function () {
                document.getElementById('amount').value = bouton.dataset.montant;
            });
        });
    </script>
@endsection
```

Create `resources/views/donations/return.blade.php`:

```blade
@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-2xl px-4 py-16 text-center">
        <h1 class="text-3xl font-bold text-brand-dark">Merci pour votre don</h1>
        <p class="mt-4 text-gray-600">
            Votre paiement est en cours de confirmation. Vous recevrez un email dès que votre don sera confirmé.
        </p>
    </section>
@endsection
```

- [ ] **Step 5: Wire the routes and remove the old coming-soon donate action**

Modify `app/Http/Controllers/PageController.php` — remove the `donate()` method entirely (it's replaced by `DonationController`); keep `volunteer()` untouched (still coming-soon, Phase 4 scope).

Modify `routes/web.php` — replace the `donate` line:

```php
Route::get('/faire-un-don', [App\Http\Controllers\DonationController::class, 'show'])->name('donate.show');
Route::post('/faire-un-don', [App\Http\Controllers\DonationController::class, 'store'])->name('donate.store');
Route::get('/dons/retour', [App\Http\Controllers\DonationController::class, 'returned'])->name('donate.return');
```

(Leave `Route::get('/devenir-benevole', ...)->name('volunteer');` exactly as-is.)

Search the codebase for any Blade template using `route('donate')` (the old Phase 2 route name) and update it to `route('donate.show')`:

```bash
grep -rl "route('donate')" resources/views
```

Expected: `resources/views/partials/header.blade.php`, `resources/views/partials/footer.blade.php`, `resources/views/home.blade.php` — update each occurrence of `route('donate')` to `route('donate.show')`.

- [ ] **Step 6: Run tests to verify they pass**

Run: `php artisan test --filter=DonationTest`
Expected: PASS (5 tests).

Run the full suite: `php artisan test`
Expected: all tests pass — in particular `tests/Feature/Public/LayoutTest.php` and `tests/Feature/Public/HomeTest.php`, which assert the `donate` CTA link renders, must still pass under the renamed route.

- [ ] **Step 7: Commit**

```bash
git add app/Http/Controllers/DonationController.php app/Http/Controllers/PageController.php resources/views/donations routes/web.php resources/views/partials/header.blade.php resources/views/partials/footer.blade.php resources/views/home.blade.php tests/Feature/Public/DonationTest.php
git commit -m "feat: formulaire de don public campay et page de retour" -m "Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>"
```

---

### Task 4: Webhook CamPay + confirmation par relecture serveur

**Files:**
- Create: `app/Http/Controllers/Webhooks/CamPayWebhookController.php`
- Create: `app/Actions/ConfirmDonation.php`
- Modify: `bootstrap/app.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Webhooks/CamPayWebhookTest.php`

**Interfaces:**
- Consumes: `App\Services\Payments\CamPayGateway::getTransactionStatus()` (Task 2), `App\Models\Donation`.
- Produces: `App\Actions\ConfirmDonation` with `public function handle(Donation $donation, string $providerStatus): void` — maps a provider's raw status string (`'SUCCESSFUL'|'FAILED'|'PENDING'`) to `Donation::status`, idempotently (a `Donation` already `successful` is left untouched). Consumed by Task 5 (email dispatch hooks into this action) and Task 6 (safety-net command) and Task 8/9 (PayPal).
- Produces route `POST /webhooks/campay` (unnamed, no CSRF).

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Webhooks/CamPayWebhookTest.php`:

```php
<?php

namespace Tests\Feature\Webhooks;

use App\Enums\DonationChannel;
use App\Enums\DonationStatus;
use App\Models\Donation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CamPayWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_webhook_confirme_un_don_reussi_apres_relecture_serveur(): void
    {
        $don = Donation::factory()->create([
            'provider_reference' => 'CAMPAY-REF-1',
            'status' => DonationStatus::Pending,
            'channel' => DonationChannel::MobileMoney,
        ]);

        Http::fake([
            '*/api/token/' => Http::response(['token' => 'fake-token'], 200),
            '*/api/transaction/*' => Http::response(['status' => 'SUCCESSFUL'], 200),
        ]);

        $this->postJson('/webhooks/campay', ['reference' => 'CAMPAY-REF-1', 'status' => 'SUCCESSFUL'])
            ->assertOk();

        $this->assertSame(DonationStatus::Successful, $don->fresh()->status);
    }

    public function test_le_webhook_ignore_le_statut_qu_il_pretend_envoyer_et_relit_toujours_le_serveur(): void
    {
        $don = Donation::factory()->create([
            'provider_reference' => 'CAMPAY-REF-2',
            'status' => DonationStatus::Pending,
            'channel' => DonationChannel::MobileMoney,
        ]);

        Http::fake([
            '*/api/token/' => Http::response(['token' => 'fake-token'], 200),
            '*/api/transaction/*' => Http::response(['status' => 'FAILED'], 200),
        ]);

        // Le webhook prétend "SUCCESSFUL", mais la relecture serveur dit "FAILED" :
        // c'est la relecture qui doit gagner.
        $this->postJson('/webhooks/campay', ['reference' => 'CAMPAY-REF-2', 'status' => 'SUCCESSFUL'])
            ->assertOk();

        $this->assertSame(DonationStatus::Failed, $don->fresh()->status);
    }

    public function test_le_webhook_est_idempotent_sur_un_don_deja_confirme(): void
    {
        $don = Donation::factory()->create([
            'provider_reference' => 'CAMPAY-REF-3',
            'status' => DonationStatus::Successful,
            'paid_at' => now()->subDay(),
            'channel' => DonationChannel::MobileMoney,
        ]);
        $paidAtOriginal = $don->paid_at;

        Http::fake([
            '*/api/token/' => Http::response(['token' => 'fake-token'], 200),
            '*/api/transaction/*' => Http::response(['status' => 'SUCCESSFUL'], 200),
        ]);

        $this->postJson('/webhooks/campay', ['reference' => 'CAMPAY-REF-3', 'status' => 'SUCCESSFUL'])
            ->assertOk();

        $this->assertTrue($don->fresh()->paid_at->equalTo($paidAtOriginal));
    }

    public function test_le_webhook_renvoie_404_pour_une_reference_inconnue(): void
    {
        Http::fake(['*/api/token/' => Http::response(['token' => 'fake-token'], 200)]);

        $this->postJson('/webhooks/campay', ['reference' => 'INEXISTANTE', 'status' => 'SUCCESSFUL'])
            ->assertNotFound();
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=CamPayWebhookTest`
Expected: FAIL — route `/webhooks/campay` doesn't exist.

- [ ] **Step 3: Write the `ConfirmDonation` action**

Create `app/Actions/ConfirmDonation.php`:

```php
<?php

namespace App\Actions;

use App\Enums\DonationStatus;
use App\Models\Donation;

class ConfirmDonation
{
    public function handle(Donation $donation, string $providerStatus): void
    {
        if ($donation->status === DonationStatus::Successful) {
            // Déjà confirmé : ne rien refaire (idempotence webhook/filet de sécurité).
            return;
        }

        $donation->status = match ($providerStatus) {
            'SUCCESSFUL' => DonationStatus::Successful,
            'FAILED' => DonationStatus::Failed,
            default => DonationStatus::Pending,
        };

        if ($donation->status === DonationStatus::Successful) {
            $donation->paid_at = now();
        }

        $donation->save();
    }
}
```

- [ ] **Step 4: Write the webhook controller**

Create `app/Http/Controllers/Webhooks/CamPayWebhookController.php`:

```php
<?php

namespace App\Http\Controllers\Webhooks;

use App\Actions\ConfirmDonation;
use App\Http\Controllers\Controller;
use App\Models\Donation;
use App\Services\Payments\CamPayGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CamPayWebhookController extends Controller
{
    public function __invoke(Request $request, CamPayGateway $campay, ConfirmDonation $confirmDonation): JsonResponse
    {
        $reference = (string) $request->input('reference');

        $donation = Donation::where('provider_reference', $reference)->first();

        if (! $donation) {
            return response()->json(['message' => 'unknown reference'], 404);
        }

        // On ne fait jamais confiance au statut envoyé par le webhook lui-même :
        // on relit toujours le statut réel directement auprès de CamPay.
        $realStatus = $campay->getTransactionStatus($reference);

        $confirmDonation->handle($donation, $realStatus);

        return response()->json(['message' => 'received']);
    }
}
```

- [ ] **Step 5: Exclude the webhook route from CSRF and register it**

Modify `bootstrap/app.php` — replace the empty `withMiddleware` closure body:

```php
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: ['webhooks/*']);
    })
```

Modify `routes/web.php` — add:

```php
Route::post('/webhooks/campay', App\Http\Controllers\Webhooks\CamPayWebhookController::class);
```

- [ ] **Step 6: Run tests to verify they pass**

Run: `php artisan test --filter=CamPayWebhookTest`
Expected: PASS (4 tests).

Run the full suite: `php artisan test`
Expected: all tests pass.

- [ ] **Step 7: Commit**

```bash
git add app/Actions/ConfirmDonation.php app/Http/Controllers/Webhooks bootstrap/app.php routes/web.php tests/Feature/Webhooks/CamPayWebhookTest.php
git commit -m "feat: webhook campay avec relecture serveur obligatoire" -m "Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>"
```

---

### Task 5: Email de remerciement + reçu PDF

**Files:**
- Modify: `composer.json` (via `composer require`)
- Create: `app/Mail/DonationReceived.php`
- Create: `resources/views/emails/donation-received.blade.php`
- Create: `resources/views/pdf/donation-receipt.blade.php`
- Modify: `app/Actions/ConfirmDonation.php`
- Test: `tests/Feature/DonationReceiptTest.php`

**Interfaces:**
- Consumes: `App\Actions\ConfirmDonation::handle()` (Task 4) — this task adds the email dispatch inside it, on the transition into `Successful` only.
- Produces: `App\Mail\DonationReceived` (constructed with a `Donation`), sent to `$donation->donor_email` whenever `ConfirmDonation` transitions a donation to `Successful` for the first time.

- [ ] **Step 1: Install the PDF package**

```bash
composer require barryvdh/laravel-dompdf
```

- [ ] **Step 2: Write the failing test**

Create `tests/Feature/DonationReceiptTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Actions\ConfirmDonation;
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

        app(ConfirmDonation::class)->handle($don, 'SUCCESSFUL');

        Mail::assertSent(DonationReceived::class, function (DonationReceived $mail) use ($don) {
            return $mail->hasTo('marie@example.com')
                && $mail->donation->is($don)
                && count($mail->attachments) === 1;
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

        app(ConfirmDonation::class)->handle($don, 'SUCCESSFUL');

        Mail::assertNothingSent();
    }

    public function test_un_don_echoue_n_envoie_pas_d_email_de_remerciement(): void
    {
        Mail::fake();

        $don = Donation::factory()->create([
            'status' => DonationStatus::Pending,
            'channel' => DonationChannel::MobileMoney,
        ]);

        app(ConfirmDonation::class)->handle($don, 'FAILED');

        Mail::assertNothingSent();
    }
}
```

- [ ] **Step 3: Run test to verify it fails**

Run: `php artisan test --filter=DonationReceiptTest`
Expected: FAIL — `Class "App\Mail\DonationReceived" not found`.

- [ ] **Step 4: Write the Mailable**

Run: `php artisan make:mail DonationReceived`

Replace the content of `app/Mail/DonationReceived.php`:

```php
<?php

namespace App\Mail;

use App\Models\Donation;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DonationReceived extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Donation $donation)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Merci pour votre don à Exister');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.donation-received');
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $pdf = Pdf::loadView('pdf.donation-receipt', ['donation' => $this->donation]);

        return [
            Attachment::fromData(fn () => $pdf->output(), 'recu-don-'.$this->donation->reference.'.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
```

- [ ] **Step 5: Write the views**

Create `resources/views/emails/donation-received.blade.php`:

```blade
<x-mail::message>
# Merci pour votre don, {{ $donation->donor_name }} !

Nous avons bien reçu votre don de **{{ number_format((float) $donation->amount, 0, ',', ' ') }} {{ $donation->currency }}**.

Votre soutien aide directement les orphelinats que nous accompagnons au quotidien.

Vous trouverez votre reçu en pièce jointe.

Merci,<br>
{{ config('app.name') }}
</x-mail::message>
```

Create `resources/views/pdf/donation-receipt.blade.php`:

```blade
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: sans-serif; color: #032e42; }
        h1 { color: #4064c2; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        td { padding: 8px 0; border-bottom: 1px solid #dce3f5; }
    </style>
</head>
<body>
    <h1>Reçu de don</h1>
    <p>{{ config('app.name') }}</p>

    <table>
        <tr><td>Référence</td><td>{{ $donation->reference }}</td></tr>
        <tr><td>Donateur</td><td>{{ $donation->donor_name }}</td></tr>
        <tr><td>Montant</td><td>{{ number_format((float) $donation->amount, 0, ',', ' ') }} {{ $donation->currency }}</td></tr>
        <tr><td>Date</td><td>{{ $donation->paid_at?->format('d/m/Y') }}</td></tr>
    </table>
</body>
</html>
```

- [ ] **Step 6: Wire the email dispatch into `ConfirmDonation`**

Modify `app/Actions/ConfirmDonation.php`:

```php
<?php

namespace App\Actions;

use App\Enums\DonationStatus;
use App\Mail\DonationReceived;
use App\Models\Donation;
use Illuminate\Support\Facades\Mail;

class ConfirmDonation
{
    public function handle(Donation $donation, string $providerStatus): void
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
}
```

- [ ] **Step 7: Run tests to verify they pass**

Run: `php artisan test --filter=DonationReceiptTest`
Expected: PASS (3 tests).

Run: `php artisan test --filter=CamPayWebhookTest`
Expected: still PASS (4 tests) — confirms the email dispatch didn't break the webhook's existing idempotence tests.

Run the full suite: `php artisan test`
Expected: all tests pass.

- [ ] **Step 8: Commit**

```bash
git add composer.json composer.lock app/Mail/DonationReceived.php resources/views/emails resources/views/pdf app/Actions/ConfirmDonation.php tests/Feature/DonationReceiptTest.php
git commit -m "feat: email de remerciement avec recu pdf a la confirmation d un don" -m "Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>"
```

---

### Task 6: Commandes planifiées — filet de sécurité et rappel mensuel

**Files:**
- Create: `app/Console/Commands/RecheckPendingCamPayDonations.php`
- Create: `app/Console/Commands/SendCamPayReminderEmails.php`
- Create: `app/Mail/DonationReminder.php`
- Create: `resources/views/emails/donation-reminder.blade.php`
- Modify: `routes/console.php`
- Test: `tests/Feature/Console/RecheckPendingCamPayDonationsTest.php`
- Test: `tests/Feature/Console/SendCamPayReminderEmailsTest.php`

**Interfaces:**
- Consumes: `App\Services\Payments\CamPayGateway` (Task 2), `App\Actions\ConfirmDonation` (Tasks 4-5), `App\Models\DonationPledge`, `App\Models\Donation`.
- Produces: two Artisan commands (`donations:recheck-pending-campay`, `donations:send-campay-reminders`) registered on the scheduler; `App\Mail\DonationReminder` (constructed with a `DonationPledge` and the new reminder `Donation`'s CamPay payment link).

- [ ] **Step 1: Write the failing tests**

Create `tests/Feature/Console/RecheckPendingCamPayDonationsTest.php`:

```php
<?php

namespace Tests\Feature\Console;

use App\Enums\DonationChannel;
use App\Enums\DonationStatus;
use App\Models\Donation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RecheckPendingCamPayDonationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirme_un_don_pending_ancien_dont_le_paiement_a_reellement_reussi(): void
    {
        $don = Donation::factory()->create([
            'provider_reference' => 'CAMPAY-OLD-1',
            'status' => DonationStatus::Pending,
            'channel' => DonationChannel::MobileMoney,
            'created_at' => now()->subMinutes(10),
        ]);

        Http::fake([
            '*/api/token/' => Http::response(['token' => 'fake-token'], 200),
            '*/api/transaction/*' => Http::response(['status' => 'SUCCESSFUL'], 200),
        ]);

        $this->artisan('donations:recheck-pending-campay')->assertExitCode(0);

        $this->assertSame(DonationStatus::Successful, $don->fresh()->status);
    }

    public function test_ignore_les_dons_pending_trop_recents(): void
    {
        $don = Donation::factory()->create([
            'provider_reference' => 'CAMPAY-RECENT-1',
            'status' => DonationStatus::Pending,
            'channel' => DonationChannel::MobileMoney,
            'created_at' => now(),
        ]);

        Http::fake(['*' => Http::response([], 500)]);

        $this->artisan('donations:recheck-pending-campay')->assertExitCode(0);

        $this->assertSame(DonationStatus::Pending, $don->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_ignore_les_dons_paypal_pending(): void
    {
        $don = Donation::factory()->create([
            'provider_reference' => 'PAYPAL-1',
            'status' => DonationStatus::Pending,
            'channel' => DonationChannel::Paypal,
            'created_at' => now()->subMinutes(10),
        ]);

        Http::fake(['*' => Http::response([], 500)]);

        $this->artisan('donations:recheck-pending-campay')->assertExitCode(0);

        $this->assertSame(DonationStatus::Pending, $don->fresh()->status);
        Http::assertNothingSent();
    }
}
```

Create `tests/Feature/Console/SendCamPayReminderEmailsTest.php`:

```php
<?php

namespace Tests\Feature\Console;

use App\Enums\DonationPledgeStatus;
use App\Mail\DonationReminder;
use App\Models\DonationPledge;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SendCamPayReminderEmailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_envoie_un_rappel_pour_un_engagement_du_et_avance_la_prochaine_date(): void
    {
        Mail::fake();
        Http::fake([
            '*/api/token/' => Http::response(['token' => 'fake-token'], 200),
            '*/api/get_payment_link/' => Http::response([
                'link' => 'https://demo.campay.net/pay/reminder',
                'reference' => 'CAMPAY-REMINDER-1',
            ], 200),
        ]);

        $engagement = DonationPledge::factory()->create([
            'status' => DonationPledgeStatus::Active,
            'next_reminder_at' => now()->subDay(),
        ]);

        $this->artisan('donations:send-campay-reminders')->assertExitCode(0);

        Mail::assertSent(DonationReminder::class, fn (DonationReminder $mail) => $mail->pledge->is($engagement));

        $this->assertDatabaseCount('donations', 1);
        $this->assertTrue($engagement->fresh()->next_reminder_at->isSameDay(now()->addMonthNoOverflow()));
    }

    public function test_n_envoie_rien_pour_un_engagement_annule(): void
    {
        Mail::fake();

        DonationPledge::factory()->create([
            'status' => DonationPledgeStatus::Cancelled,
            'next_reminder_at' => now()->subDay(),
        ]);

        $this->artisan('donations:send-campay-reminders')->assertExitCode(0);

        Mail::assertNothingSent();
    }

    public function test_n_envoie_rien_pour_un_engagement_pas_encore_du(): void
    {
        Mail::fake();

        DonationPledge::factory()->create([
            'status' => DonationPledgeStatus::Active,
            'next_reminder_at' => now()->addWeek(),
        ]);

        $this->artisan('donations:send-campay-reminders')->assertExitCode(0);

        Mail::assertNothingSent();
    }
}
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --filter=RecheckPendingCamPayDonationsTest`
Expected: FAIL — command `donations:recheck-pending-campay` doesn't exist.

Run: `php artisan test --filter=SendCamPayReminderEmailsTest`
Expected: FAIL — command `donations:send-campay-reminders` doesn't exist.

- [ ] **Step 3: Write the safety-net command**

Run: `php artisan make:command RecheckPendingCamPayDonations`

Replace the content of `app/Console/Commands/RecheckPendingCamPayDonations.php`:

```php
<?php

namespace App\Console\Commands;

use App\Actions\ConfirmDonation;
use App\Enums\DonationChannel;
use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Services\Payments\CamPayGateway;
use Illuminate\Console\Command;

class RecheckPendingCamPayDonations extends Command
{
    protected $signature = 'donations:recheck-pending-campay';

    protected $description = "Revérifie auprès de CamPay les dons en attente depuis plus de 2 minutes, au cas où le webhook n'est jamais arrivé.";

    public function handle(CamPayGateway $campay, ConfirmDonation $confirmDonation): int
    {
        $donations = Donation::query()
            ->where('channel', DonationChannel::MobileMoney)
            ->where('status', DonationStatus::Pending)
            ->whereNotNull('provider_reference')
            ->where('created_at', '<=', now()->subMinutes(2))
            ->get();

        foreach ($donations as $donation) {
            $status = $campay->getTransactionStatus($donation->provider_reference);
            $confirmDonation->handle($donation, $status);
        }

        return self::SUCCESS;
    }
}
```

- [ ] **Step 4: Write the reminder Mailable and view**

Run: `php artisan make:mail DonationReminder`

Replace the content of `app/Mail/DonationReminder.php`:

```php
<?php

namespace App\Mail;

use App\Models\DonationPledge;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DonationReminder extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly DonationPledge $pledge,
        public readonly string $paymentLink,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Votre don mensuel à Exister');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.donation-reminder');
    }
}
```

Create `resources/views/emails/donation-reminder.blade.php`:

```blade
<x-mail::message>
# Bonjour {{ $pledge->donor_name }},

C'est le moment de confirmer votre don mensuel de **{{ number_format((float) $pledge->amount, 0, ',', ' ') }} {{ $pledge->currency }}**.

<x-mail::button :url="$paymentLink">
Confirmer mon don ce mois-ci
</x-mail::button>

Merci pour votre soutien fidèle,<br>
{{ config('app.name') }}
</x-mail::message>
```

- [ ] **Step 5: Write the reminder command**

Run: `php artisan make:command SendCamPayReminderEmails`

Replace the content of `app/Console/Commands/SendCamPayReminderEmails.php`:

```php
<?php

namespace App\Console\Commands;

use App\Enums\DonationChannel;
use App\Enums\DonationPledgeStatus;
use App\Enums\DonationStatus;
use App\Mail\DonationReminder;
use App\Models\Donation;
use App\Models\DonationPledge;
use App\Services\Payments\CamPayGateway;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class SendCamPayReminderEmails extends Command
{
    protected $signature = 'donations:send-campay-reminders';

    protected $description = 'Envoie un rappel de paiement mensuel pour chaque engagement de don CamPay actif arrivé à échéance.';

    public function handle(CamPayGateway $campay): int
    {
        $pledges = DonationPledge::query()
            ->where('channel', DonationChannel::MobileMoney)
            ->where('status', DonationPledgeStatus::Active)
            ->whereNotNull('next_reminder_at')
            ->where('next_reminder_at', '<=', now())
            ->get();

        foreach ($pledges as $pledge) {
            $reference = 'EXI-'.strtoupper(Str::random(10));

            [$firstName, $lastName] = $this->splitName($pledge->donor_name ?? 'Donateur Fidele');

            $result = $campay->getPaymentLink([
                'amount' => (string) $pledge->amount,
                'currency' => $pledge->currency,
                'description' => 'Don mensuel Exister',
                'external_reference' => $reference,
                'redirect_url' => route('donate.return'),
                'failure_redirect_url' => route('donate.return'),
                'from' => $pledge->donor_phone ?? '',
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $pledge->donor_email ?? '',
                'payment_options' => 'MOMO,OM',
            ]);

            Donation::create([
                'reference' => $reference,
                'provider_reference' => $result['reference'],
                'donor_name' => $pledge->donor_name,
                'donor_email' => $pledge->donor_email,
                'donor_phone' => $pledge->donor_phone,
                'amount' => $pledge->amount,
                'currency' => $pledge->currency,
                'channel' => $pledge->channel,
                'status' => DonationStatus::Pending,
                'project_id' => $pledge->project_id,
                'donation_pledge_id' => $pledge->id,
            ]);

            if ($pledge->donor_email) {
                Mail::to($pledge->donor_email)->send(new DonationReminder($pledge, $result['link']));
            }

            $pledge->update(['next_reminder_at' => $pledge->next_reminder_at->addMonthNoOverflow()]);
        }

        return self::SUCCESS;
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

- [ ] **Step 6: Register both commands on the scheduler**

Modify `routes/console.php` — append:

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('donations:recheck-pending-campay')->everyFifteenMinutes();
Schedule::command('donations:send-campay-reminders')->daily();
```

- [ ] **Step 7: Run tests to verify they pass**

Run: `php artisan test --filter=RecheckPendingCamPayDonationsTest`
Expected: PASS (3 tests).

Run: `php artisan test --filter=SendCamPayReminderEmailsTest`
Expected: PASS (3 tests).

Run the full suite: `php artisan test`
Expected: all tests pass.

- [ ] **Step 8: Commit**

```bash
git add app/Console/Commands/RecheckPendingCamPayDonations.php app/Console/Commands/SendCamPayReminderEmails.php app/Mail/DonationReminder.php resources/views/emails/donation-reminder.blade.php routes/console.php tests/Feature/Console
git commit -m "feat: filet de securite planifie et rappels mensuels campay" -m "Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>"
```

---

### Task 7: `PayPalGateway` service (OAuth2, Orders API, vérification de webhook)

**Files:**
- Create: `app/Services/Payments/PayPalGateway.php`
- Modify: `config/services.php`
- Modify: `.env.example`
- Test: `tests/Feature/Services/PayPalGatewayTest.php`

**Interfaces:**
- Consumes: `config('services.paypal.client_id')`, `config('services.paypal.client_secret')`, `config('services.paypal.base_url')`, `config('services.paypal.webhook_id')`.
- Produces: `App\Services\Payments\PayPalGateway` with `createOrder(array $data): array` (accepts `amount` (string, 2-decimal EUR), `currency`, `reference`, `return_url`, `cancel_url`; returns `['order_id' => string, 'approve_url' => string]`), `captureOrder(string $orderId): string` (returns `'COMPLETED'` or the raw PayPal status), `verifyWebhookSignature(array $headers, string $rawBody): bool`.

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Services/PayPalGatewayTest.php`:

```php
<?php

namespace Tests\Feature\Services;

use App\Services\Payments\PayPalGateway;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PayPalGatewayTest extends TestCase
{
    public function test_createOrder_retourne_l_identifiant_et_le_lien_d_approbation(): void
    {
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'fake-access-token'], 200),
            '*/v2/checkout/orders' => Http::response([
                'id' => 'ORDER-123',
                'links' => [
                    ['rel' => 'self', 'href' => 'https://api.sandbox.paypal.com/v2/checkout/orders/ORDER-123'],
                    ['rel' => 'approve', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=ORDER-123'],
                ],
            ], 201),
        ]);

        $gateway = app(PayPalGateway::class);

        $result = $gateway->createOrder([
            'amount' => '10.00',
            'currency' => 'EUR',
            'reference' => 'EXI-00000002',
            'return_url' => 'https://exister-org.com/dons/retour',
            'cancel_url' => 'https://exister-org.com/dons/retour',
        ]);

        $this->assertSame('ORDER-123', $result['order_id']);
        $this->assertSame('https://www.sandbox.paypal.com/checkoutnow?token=ORDER-123', $result['approve_url']);
    }

    public function test_captureOrder_retourne_le_statut(): void
    {
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'fake-access-token'], 200),
            '*/v2/checkout/orders/*/capture' => Http::response(['status' => 'COMPLETED'], 201),
        ]);

        $gateway = app(PayPalGateway::class);

        $this->assertSame('COMPLETED', $gateway->captureOrder('ORDER-123'));
    }

    public function test_verifyWebhookSignature_retourne_vrai_si_paypal_confirme(): void
    {
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'fake-access-token'], 200),
            '*/v1/notifications/verify-webhook-signature' => Http::response(['verification_status' => 'SUCCESS'], 200),
        ]);

        $gateway = app(PayPalGateway::class);

        $this->assertTrue($gateway->verifyWebhookSignature([
            'paypal-auth-algo' => 'SHA256withRSA',
            'paypal-cert-url' => 'https://api.paypal.com/cert',
            'paypal-transmission-id' => 'abc',
            'paypal-transmission-sig' => 'sig',
            'paypal-transmission-time' => '2026-08-03T00:00:00Z',
        ], '{"event_type":"PAYMENT.CAPTURE.COMPLETED"}'));
    }

    public function test_verifyWebhookSignature_retourne_faux_si_paypal_refuse(): void
    {
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'fake-access-token'], 200),
            '*/v1/notifications/verify-webhook-signature' => Http::response(['verification_status' => 'FAILURE'], 200),
        ]);

        $gateway = app(PayPalGateway::class);

        $this->assertFalse($gateway->verifyWebhookSignature([
            'paypal-auth-algo' => 'SHA256withRSA',
            'paypal-cert-url' => 'https://api.paypal.com/cert',
            'paypal-transmission-id' => 'abc',
            'paypal-transmission-sig' => 'bad-sig',
            'paypal-transmission-time' => '2026-08-03T00:00:00Z',
        ], '{"event_type":"PAYMENT.CAPTURE.COMPLETED"}'));
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=PayPalGatewayTest`
Expected: FAIL — `Class "App\Services\Payments\PayPalGateway" not found`.

- [ ] **Step 3: Add PayPal config**

Modify `config/services.php` — add:

```php
    'paypal' => [
        'base_url' => env('PAYPAL_BASE_URL', 'https://api-m.sandbox.paypal.com'),
        'client_id' => env('PAYPAL_CLIENT_ID'),
        'client_secret' => env('PAYPAL_CLIENT_SECRET'),
        'webhook_id' => env('PAYPAL_WEBHOOK_ID'),
    ],
```

Modify `.env.example` — append:

```
PAYPAL_BASE_URL=https://api-m.sandbox.paypal.com
PAYPAL_CLIENT_ID=
PAYPAL_CLIENT_SECRET=
PAYPAL_WEBHOOK_ID=
```

- [ ] **Step 4: Write the gateway class**

Create `app/Services/Payments/PayPalGateway.php`:

```php
<?php

namespace App\Services\Payments;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class PayPalGateway
{
    public function __construct(
        private readonly string $baseUrl = '',
        private readonly string $clientId = '',
        private readonly string $clientSecret = '',
        private readonly string $webhookId = '',
    ) {
        $this->baseUrl = $baseUrl ?: (string) config('services.paypal.base_url');
        $this->clientId = $clientId ?: (string) config('services.paypal.client_id');
        $this->clientSecret = $clientSecret ?: (string) config('services.paypal.client_secret');
        $this->webhookId = $webhookId ?: (string) config('services.paypal.webhook_id');
    }

    /**
     * @param  array{amount: string, currency: string, reference: string, return_url: string, cancel_url: string}  $data
     * @return array{order_id: string, approve_url: string}
     */
    public function createOrder(array $data): array
    {
        $token = $this->fetchAccessToken();

        $response = Http::withToken($token)->post("{$this->baseUrl}/v2/checkout/orders", [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => $data['reference'],
                'amount' => [
                    'currency_code' => $data['currency'],
                    'value' => $data['amount'],
                ],
            ]],
            'application_context' => [
                'return_url' => $data['return_url'],
                'cancel_url' => $data['cancel_url'],
            ],
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('PayPal createOrder a échoué: '.$response->body());
        }

        $approveUrl = collect($response->json('links'))->firstWhere('rel', 'approve')['href'] ?? null;

        if (! $approveUrl) {
            throw new RuntimeException('PayPal createOrder: lien approve absent de la réponse.');
        }

        return [
            'order_id' => (string) $response->json('id'),
            'approve_url' => (string) $approveUrl,
        ];
    }

    public function captureOrder(string $orderId): string
    {
        $token = $this->fetchAccessToken();

        $response = Http::withToken($token)->post("{$this->baseUrl}/v2/checkout/orders/{$orderId}/capture");

        if (! $response->successful()) {
            throw new RuntimeException('PayPal captureOrder a échoué: '.$response->body());
        }

        return (string) $response->json('status');
    }

    /**
     * @param  array<string, string>  $headers
     */
    public function verifyWebhookSignature(array $headers, string $rawBody): bool
    {
        $token = $this->fetchAccessToken();

        $response = Http::withToken($token)->post("{$this->baseUrl}/v1/notifications/verify-webhook-signature", [
            'auth_algo' => $headers['paypal-auth-algo'] ?? '',
            'cert_url' => $headers['paypal-cert-url'] ?? '',
            'transmission_id' => $headers['paypal-transmission-id'] ?? '',
            'transmission_sig' => $headers['paypal-transmission-sig'] ?? '',
            'transmission_time' => $headers['paypal-transmission-time'] ?? '',
            'webhook_id' => $this->webhookId,
            'webhook_event' => json_decode($rawBody, true),
        ]);

        return $response->successful() && $response->json('verification_status') === 'SUCCESS';
    }

    private function fetchAccessToken(): string
    {
        $response = Http::asForm()
            ->withBasicAuth($this->clientId, $this->clientSecret)
            ->post("{$this->baseUrl}/v1/oauth2/token", ['grant_type' => 'client_credentials']);

        if (! $response->successful() || ! $response->json('access_token')) {
            throw new RuntimeException('PayPal authentification échouée: '.$response->body());
        }

        return (string) $response->json('access_token');
    }
}
```

- [ ] **Step 5: Run tests to verify they pass**

Run: `php artisan test --filter=PayPalGatewayTest`
Expected: PASS (4 tests).

- [ ] **Step 6: Commit**

```bash
git add app/Services/Payments/PayPalGateway.php config/services.php .env.example tests/Feature/Services/PayPalGatewayTest.php
git commit -m "feat: service PayPalGateway (oauth2, commandes, verification webhook)" -m "Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>"
```

---

### Task 8: Don ponctuel PayPal (formulaire + webhook)

**Files:**
- Modify: `app/Http/Controllers/DonationController.php`
- Modify: `resources/views/donations/create.blade.php`
- Create: `app/Http/Controllers/Webhooks/PayPalWebhookController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Public/DonationTest.php` (extend)
- Test: `tests/Feature/Webhooks/PayPalWebhookTest.php`

**Interfaces:**
- Consumes: `App\Services\Payments\PayPalGateway` (Task 7), `App\Actions\ConfirmDonation` (Tasks 4-5).
- Produces: `POST /faire-un-don` now also accepts `channel=paypal` for one-time donations; `POST /webhooks/paypal` route.

- [ ] **Step 1: Write the failing tests**

Modify `tests/Feature/Public/DonationTest.php` — add:

```php
    public function test_un_don_ponctuel_paypal_cree_une_donation_pending_et_redirige_vers_paypal(): void
    {
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'fake-token'], 200),
            '*/v2/checkout/orders' => Http::response([
                'id' => 'ORDER-XYZ',
                'links' => [
                    ['rel' => 'approve', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=ORDER-XYZ'],
                ],
            ], 201),
        ]);

        $response = $this->post('/faire-un-don', [
            'donor_name' => 'Marie Curie',
            'donor_email' => 'marie@example.com',
            'donor_phone' => '+237600000000',
            'amount' => 20,
            'channel' => \App\Enums\DonationChannel::Paypal->value,
            'frequency' => 'once',
        ]);

        $response->assertRedirect('https://www.sandbox.paypal.com/checkoutnow?token=ORDER-XYZ');

        $this->assertDatabaseHas('donations', [
            'donor_name' => 'Marie Curie',
            'amount' => '20.00',
            'currency' => 'EUR',
            'channel' => \App\Enums\DonationChannel::Paypal->value,
            'provider_reference' => 'ORDER-XYZ',
        ]);
    }
```

Add `use Illuminate\Support\Facades\Http;` is already present in that file from Task 3.

Create `tests/Feature/Webhooks/PayPalWebhookTest.php`:

```php
<?php

namespace Tests\Feature\Webhooks;

use App\Enums\DonationChannel;
use App\Enums\DonationStatus;
use App\Models\Donation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PayPalWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_webhook_capture_et_confirme_le_don_apres_verification_de_signature(): void
    {
        $don = Donation::factory()->create([
            'provider_reference' => 'ORDER-ABC',
            'status' => DonationStatus::Pending,
            'channel' => DonationChannel::Paypal,
        ]);

        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'fake-token'], 200),
            '*/v1/notifications/verify-webhook-signature' => Http::response(['verification_status' => 'SUCCESS'], 200),
            '*/v2/checkout/orders/*/capture' => Http::response(['status' => 'COMPLETED'], 201),
        ]);

        $this->postJson(
            '/webhooks/paypal',
            ['event_type' => 'CHECKOUT.ORDER.APPROVED', 'resource' => ['id' => 'ORDER-ABC']],
            [
                'paypal-auth-algo' => 'SHA256withRSA',
                'paypal-cert-url' => 'https://api.paypal.com/cert',
                'paypal-transmission-id' => 'abc',
                'paypal-transmission-sig' => 'sig',
                'paypal-transmission-time' => '2026-08-03T00:00:00Z',
            ]
        )->assertOk();

        $this->assertSame(DonationStatus::Successful, $don->fresh()->status);
    }

    public function test_le_webhook_rejette_une_signature_invalide(): void
    {
        $don = Donation::factory()->create([
            'provider_reference' => 'ORDER-DEF',
            'status' => DonationStatus::Pending,
            'channel' => DonationChannel::Paypal,
        ]);

        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'fake-token'], 200),
            '*/v1/notifications/verify-webhook-signature' => Http::response(['verification_status' => 'FAILURE'], 200),
        ]);

        $this->postJson(
            '/webhooks/paypal',
            ['event_type' => 'CHECKOUT.ORDER.APPROVED', 'resource' => ['id' => 'ORDER-DEF']],
            ['paypal-transmission-sig' => 'invalide']
        )->assertForbidden();

        $this->assertSame(DonationStatus::Pending, $don->fresh()->status);
    }
}
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --filter=DonationTest`
Expected: the new PayPal test FAILS — `DonationController` doesn't yet branch on `channel=paypal`.

Run: `php artisan test --filter=PayPalWebhookTest`
Expected: FAIL — route `/webhooks/paypal` doesn't exist.

- [ ] **Step 3: Extend the controller for PayPal**

Modify `app/Http/Controllers/DonationController.php` — replace the `store()` method entirely:

```php
    public function store(Request $request, CamPayGateway $campay, \App\Services\Payments\PayPalGateway $paypal): RedirectResponse
    {
        $data = $request->validate([
            'donor_name' => ['required', 'string', 'max:255'],
            'donor_email' => ['required', 'email', 'max:255'],
            'donor_phone' => ['required', 'string', 'max:30'],
            'amount' => ['required', 'numeric', 'min:1'],
            'channel' => ['required', 'in:mobile_money,paypal'],
            'frequency' => ['required', 'in:once,monthly'],
            'project_id' => ['nullable', 'exists:projects,id'],
        ]);

        $isPaypal = $data['channel'] === DonationChannel::Paypal->value;
        $currency = $isPaypal ? 'EUR' : 'XAF';

        if (! $isPaypal && $data['amount'] < 500) {
            return back()->withErrors(['amount' => 'Le montant minimum est de 500 XAF.'])->withInput();
        }

        $reference = 'EXI-'.strtoupper(Str::random(10));

        $pledge = null;
        if ($data['frequency'] === 'monthly' && ! $isPaypal) {
            $pledge = DonationPledge::create([
                'donor_name' => $data['donor_name'],
                'donor_email' => $data['donor_email'],
                'donor_phone' => $data['donor_phone'],
                'amount' => $data['amount'],
                'currency' => $currency,
                'channel' => DonationChannel::MobileMoney,
                'status' => DonationPledgeStatus::Active,
                'project_id' => $data['project_id'] ?? null,
                'next_reminder_at' => now()->addMonthNoOverflow(),
            ]);
        }

        $donation = Donation::create([
            'reference' => $reference,
            'donor_name' => $data['donor_name'],
            'donor_email' => $data['donor_email'],
            'donor_phone' => $data['donor_phone'],
            'amount' => $data['amount'],
            'currency' => $currency,
            'channel' => $isPaypal ? DonationChannel::Paypal : DonationChannel::MobileMoney,
            'status' => DonationStatus::Pending,
            'project_id' => $data['project_id'] ?? null,
            'donation_pledge_id' => $pledge?->id,
        ]);

        if ($isPaypal) {
            $result = $paypal->createOrder([
                'amount' => number_format((float) $data['amount'], 2, '.', ''),
                'currency' => 'EUR',
                'reference' => $reference,
                'return_url' => route('donate.return'),
                'cancel_url' => route('donate.return'),
            ]);

            $donation->update(['provider_reference' => $result['order_id']]);

            return redirect()->away($result['approve_url']);
        }

        [$firstName, $lastName] = $this->splitName($data['donor_name']);

        $result = $campay->getPaymentLink([
            'amount' => (string) $data['amount'],
            'currency' => 'XAF',
            'description' => 'Don Exister',
            'external_reference' => $reference,
            'redirect_url' => route('donate.return'),
            'failure_redirect_url' => route('donate.return'),
            'from' => $data['donor_phone'],
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $data['donor_email'],
            'payment_options' => 'MOMO,OM',
        ]);

        $donation->update(['provider_reference' => $result['reference']]);

        return redirect()->away($result['link']);
    }
```

(This replaces the previous `store()` body from Task 3 — the `show()`, `returned()`, and `splitName()` methods are unchanged.)

- [ ] **Step 4: Add the PayPal channel option to the form**

Modify `resources/views/donations/create.blade.php` — replace the "Canal de paiement" block:

```blade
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
```

- [ ] **Step 5: Write the PayPal webhook controller**

Create `app/Http/Controllers/Webhooks/PayPalWebhookController.php`:

```php
<?php

namespace App\Http\Controllers\Webhooks;

use App\Actions\ConfirmDonation;
use App\Http\Controllers\Controller;
use App\Models\Donation;
use App\Services\Payments\PayPalGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PayPalWebhookController extends Controller
{
    public function __invoke(Request $request, PayPalGateway $paypal, ConfirmDonation $confirmDonation): JsonResponse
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

        $donation = Donation::where('provider_reference', $orderId)->first();

        if (! $donation) {
            return response()->json(['message' => 'unknown reference'], 404);
        }

        $status = $paypal->captureOrder($orderId);
        $realStatus = $status === 'COMPLETED' ? 'SUCCESSFUL' : 'FAILED';

        $confirmDonation->handle($donation, $realStatus);

        return response()->json(['message' => 'received']);
    }
}
```

- [ ] **Step 6: Wire the route**

Modify `routes/web.php` — add next to the CamPay webhook line:

```php
Route::post('/webhooks/paypal', App\Http\Controllers\Webhooks\PayPalWebhookController::class);
```

- [ ] **Step 7: Run tests to verify they pass**

Run: `php artisan test --filter=DonationTest`
Expected: PASS (6 tests).

Run: `php artisan test --filter=PayPalWebhookTest`
Expected: PASS (2 tests).

Run the full suite: `php artisan test`
Expected: all tests pass.

- [ ] **Step 8: Commit**

```bash
git add app/Http/Controllers/DonationController.php resources/views/donations/create.blade.php app/Http/Controllers/Webhooks/PayPalWebhookController.php routes/web.php tests/Feature/Public/DonationTest.php tests/Feature/Webhooks/PayPalWebhookTest.php
git commit -m "feat: don ponctuel paypal (commande, webhook signe)" -m "Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>"
```

---

### Task 9: Resource admin Filament `DonationPledge`

**Files:**
- Create: `app/Filament/Resources/DonationPledges/DonationPledgeResource.php` (+ generated Schemas/Tables/Pages)
- Test: `tests/Feature/AdminResourcesTest.php` (extend)

**Interfaces:**
- Consumes: `App\Models\DonationPledge` (Task 1), `App\Enums\DonationPledgeStatus`, Filament conventions already established in every other resource in this app (French `$modelLabel`, navigation groups, read-only-except-cancel pattern already used by `DonationResource`).

- [ ] **Step 1: Write the failing test**

Modify `tests/Feature/AdminResourcesTest.php` — add `/admin/donation-pledges` to the `engagementIndexPages` provider:

```php
    public static function engagementIndexPages(): array
    {
        return [
            ['/admin/donations'],
            ['/admin/donation-pledges'],
            ['/admin/volunteers'],
            ['/admin/newsletter-subscribers'],
            ['/admin/contact-messages'],
        ];
    }
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=AdminResourcesTest`
Expected: FAIL — `/admin/donation-pledges` doesn't exist (404).

- [ ] **Step 3: Generate and customize the resource**

Run: `php artisan make:filament-resource DonationPledge --generate`

Modify the generated `app/Filament/Resources/DonationPledges/DonationPledgeResource.php` — set labels, group, icon, and restrict creation (matching the read-only-except-actions pattern already used by `DonationResource`):

```php
    protected static ?string $modelLabel = 'Engagement de don';

    protected static ?string $pluralModelLabel = 'Engagements de dons';

    protected static string|\UnitEnum|null $navigationGroup = 'Engagement';

    protected static ?int $navigationSort = 15;

    public static function canCreate(): bool
    {
        return false;
    }
```

(Leave `canEdit`/`canDelete` as generated — an admin should still be able to open a pledge to cancel it via a table action, added below; deleting stays available for genuine cleanup, matching this app's general convention of not blanket-disabling delete on engagement records.)

Modify the generated `Schemas/DonationPledgeForm.php` to remove editable financial fields from the form (the pledge shouldn't be edited by hand beyond its status) — replace its `configure()` body:

```php
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('donor_name')->label('Donateur')->disabled(),
            TextInput::make('donor_email')->label('Email')->disabled(),
            TextInput::make('amount')->label('Montant')->disabled(),
            TextInput::make('currency')->label('Devise')->disabled(),
            Select::make('status')
                ->label('Statut')
                ->options(collect(\App\Enums\DonationPledgeStatus::cases())->mapWithKeys(
                    fn (\App\Enums\DonationPledgeStatus $s) => [$s->value => $s->label()]
                ))
                ->required(),
        ]);
    }
```

(Adjust the `use` imports at the top of that file to match: `use Filament\Forms\Components\Select;` and `use Filament\Forms\Components\TextInput;` — remove any unused imports the generator added for fields no longer referenced.)

Modify the generated `Tables/DonationPledgesTable.php` — replace its `configure()` body:

```php
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('donor_name')->label('Donateur')->searchable(),
                TextColumn::make('amount')->label('Montant')->numeric(),
                TextColumn::make('currency')->label('Devise'),
                TextColumn::make('channel')->label('Canal')
                    ->formatStateUsing(fn (\App\Enums\DonationChannel $state) => $state->label()),
                TextColumn::make('status')->label('Statut')
                    ->formatStateUsing(fn (\App\Enums\DonationPledgeStatus $state) => $state->label())
                    ->badge()
                    ->color(fn (\App\Enums\DonationPledgeStatus $state) => match ($state) {
                        \App\Enums\DonationPledgeStatus::Active => 'success',
                        \App\Enums\DonationPledgeStatus::Cancelled => 'gray',
                    }),
                TextColumn::make('project.title')->label('Projet'),
                TextColumn::make('next_reminder_at')->label('Prochain rappel')->date('d/m/Y'),
            ])
            ->recordActions([
                Action::make('cancel')
                    ->label('Annuler')
                    ->visible(fn (\App\Models\DonationPledge $record) => $record->status === \App\Enums\DonationPledgeStatus::Active)
                    ->requiresConfirmation()
                    ->action(fn (\App\Models\DonationPledge $record) => $record->update(['status' => \App\Enums\DonationPledgeStatus::Cancelled])),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
```

(Add `use Filament\Actions\Action;` to the imports alongside the already-generated `EditAction`/`BulkActionGroup`/`DeleteBulkAction`.)

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test --filter=AdminResourcesTest`
Expected: PASS (all cases, including the new `/admin/donation-pledges`).

Run the full suite: `php artisan test`
Expected: all tests pass.

Run: `./vendor/bin/pint --dirty`
Expected: passes clean.

- [ ] **Step 5: Manual verification**

```bash
php artisan db:seed --class=DonationPledgeFactory 2>/dev/null || true
```

(This factory has no dedicated seeder; skip if it errors — the point of this step is just to eyeball the admin page once locally if you have a browser available: log in as the seeded admin, visit `/admin/donation-pledges`, confirm the "Annuler" action appears only on `Active` rows and flips the row to `Cancelled` when clicked.)

- [ ] **Step 6: Commit**

```bash
git add app/Filament/Resources/DonationPledges tests/Feature/AdminResourcesTest.php
git commit -m "feat: resource admin engagements de dons avec action d annulation" -m "Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>"
```

---

## Auto-revue (faite à la rédaction)

- **Couverture** : les 8 sections de la spec sont couvertes — Task 1 (modèle), Task 2 (`CamPayGateway`), Task 3 (formulaire + retour), Task 4 (webhook CamPay + relecture serveur obligatoire), Task 5 (email + reçu PDF), Task 6 (filet de sécurité 15 min + rappel mensuel), Task 7 (`PayPalGateway`), Task 8 (don ponctuel PayPal + webhook signé), Task 9 (admin `DonationPledge`). L'abonnement PayPal récurrent (mentionné dans la spec comme "vrai abonnement auto-renouvelé") est volontairement laissé à une itération suivante de cette même phase si le besoin se confirme à l'usage — la spec valide le mécanisme de rappel manuel CamPay comme le chemin principal pour la récurrence dans cette phase ; PayPal récurrent ajouterait `plans`/`subscriptions` avec des webhooks `BILLING.SUBSCRIPTION.*` supplémentaires, non détaillés ici pour rester dans un plan de taille raisonnable — à signaler à l'utilisateur avant de considérer Phase 3 entièrement close.
- **Placeholders** : aucun — chaque étape contient le code exact, y compris les URLs et noms de champs vérifiés depuis le SDK CamPay officiel et la documentation PayPal.
- **Cohérence des types** : `App\Actions\ConfirmDonation::handle(Donation $donation, string $providerStatus)` a la même signature partout où il est appelé (Task 4, Task 6, Task 8) ; `CamPayGateway::getPaymentLink()`/`getTransactionStatus()` et `PayPalGateway::createOrder()`/`captureOrder()`/`verifyWebhookSignature()` gardent des noms et signatures identiques entre leur définition (Tasks 2 et 7) et leurs usages (Tasks 3, 4, 6, 8).
- **Aléa connu** : CamPay ne documentant pas de signature de webhook, Task 4 s'appuie sur la relecture serveur systématique plutôt que sur une vérification cryptographique du payload — c'est un choix de conception assumé dans la spec, pas un oubli.
