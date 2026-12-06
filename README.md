# Exister — refonte Laravel

Site de l'ONG camerounaise **Exister** (exister-org.com), reconstruit en Laravel 12 + Filament 4 pour remplacer l'ancien code procédural PHP.

## Installation locale

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

## Accès admin (panel Filament)

- URL : `/admin` (ex. `http://localhost:8000/admin` en local)
- Compte créé par `php artisan db:seed` (seeder `AdminUserSeeder`) :
  - **Email** : `admin@exister-org.com`
  - **Mot de passe** : valeur de la variable d'environnement `ADMIN_SEED_PASSWORD` (par défaut `ChangezMoi!2026` si non définie — **à changer avant toute mise en production**, y compris en la redéfinissant dans `.env` avant le premier `db:seed`)
- Rôles disponibles : `Admin` (accès complet), `Editor` (accès au panel, droits restreints selon les resources), `Member` (aucun accès au panel — compte public uniquement, voir ci-dessous)

Le mot de passe de `admin@exister-org.com` n'est initialisé qu'à la création du compte : ré-exécuter `db:seed` sur une base existante ne l'écrase jamais.

## Comptes publics

Depuis la Phase 4, le site a de vrais comptes publics (inscription/connexion via Laravel Breeze, indépendants du panel admin) :

- Inscription : `/inscription`
- Connexion : `/connexion`
- Espace membre (adhésion, parrainage, historique de dons, profil) : `/mon-compte` — nécessite un compte avec email vérifié

Un compte public (`role = member`) n'a jamais accès à `/admin`, quel que soit son statut d'adhésion — seuls les rôles `Admin`/`Editor` peuvent se connecter au panel.

## Documentation du projet

- `deploy/README.md` — mise en production sur l'hébergement cPanel (Camoo) : déploiement, réglages du `.env`, diagnostic des pannes.
- `deploy/HOSTINGER.md` — installation et mises à jour sur Hostinger (`existerweb.org`), qui remplace Camoo.
- `docs/charte-graphique.md` — charte graphique (couleurs, typographie, logos) extraite de l'ancien site.
- `docs/superpowers/specs/` — spécifications de conception, une par phase.
- `docs/superpowers/plans/` — plans d'implémentation détaillés, une par phase.

## Tests

```bash
php artisan test
```
