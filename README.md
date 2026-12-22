# Exister: Laravel rebuild of an NGO website

Website and back office of **Exister**, a Cameroonian NGO (live at [existerweb.org](https://existerweb.org)). I rebuilt it from legacy procedural PHP into **Laravel 12** with a **Filament 4** admin panel. I designed, built, tested and deployed it myself.

## What it does

- **Public site**: projects and project updates, activities and events, news, centers, team, partners, testimonials and a donor gallery.
- **Member accounts** (Laravel Breeze): sign-up, email verification, membership, referrals, donation history, data export and account deletion.
- **Donations and payments**: online donations and membership payments through **CamPay** (mobile money) and **PayPal**, with webhook handling, payment confirmation and donation receipts. In-kind donations and pledges are tracked too.
- **Admin panel** (`/admin`, Filament): content, members, donations, volunteers and newsletter campaigns, with role-based access (Admin, Editor, Member).
- **Integrations**: automatic publishing of activities to a Facebook page, newsletter sending through queued jobs.
- **Privacy**: scheduled purge of expired personal data, member data export.

## Stack

Laravel 12, PHP 8.2, Filament 4, Laravel Breeze, MySQL, Vite, queued jobs, PHPUnit.

## Webhooks

Payment providers call back into the app to confirm payments. Both webhooks have feature tests (`tests/Feature/Webhooks`): `CamPayWebhookTest.php` and `PayPalWebhookTest.php`.

## Tests

More than 30 feature test files cover the admin access rules, payments, webhooks, member accounts, newsletters and data retention.

```bash
php artisan test
```

## Local setup

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
# set ADMIN_SEED_PASSWORD in .env before seeding
php artisan migrate --seed
npm run build
php artisan serve
```

The admin panel is at `/admin`. The seeder creates the first administrator with the password from `ADMIN_SEED_PASSWORD` and stops with an error if it is not set. Running the seeder again never overwrites an existing password.

Public member pages: `/inscription` (sign up), `/connexion` (log in), `/mon-compte` (member area, verified email required). Member accounts never have access to `/admin`.

## Project docs

- `docs/charte-graphique.md`: brand guidelines extracted from the old site.
- `docs/superpowers/specs/` and `docs/superpowers/plans/`: the design spec and implementation plan for each phase. AI coding tools were used for planning and implementation.

## Author

Jean François Hanga, [github.com/hanga77](https://github.com/hanga77)
