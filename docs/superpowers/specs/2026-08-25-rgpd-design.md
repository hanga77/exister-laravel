# RGPD — Spec de conception

**Sous-projet 2/4 de la Phase 6** (i18n FR/EN, SEO, accessibilité, RGPD — décomposée en sous-projets indépendants, sur le modèle de la Phase 5bis).

## Contexte et motivation

Exister est une ONG camerounaise ; le RGPD (règlement européen) ne s'applique pas forcément de plein droit, mais s'aligner sur son standard (transparence sur les données collectées, droit d'accès, droit à l'effacement) est une bonne pratique qui rassure les donateurs et adhérents, notamment internationaux. Cette spec ne vise donc pas une conformité légale stricte et exhaustive, mais une implémentation raisonnable et honnête des mécanismes attendus par un utilisateur soucieux de ses données.

Le site collecte déjà des données personnelles et financières réelles en production depuis les Phases 3-5 (paiements CamPay/PayPal, comptes membres, adhésions, candidatures bénévoles, newsletter, contact) sans aucune page de confidentialité, aucun mécanisme d'export ou de suppression de compte, et aucune politique de rétention appliquée.

## État des lieux du modèle de données (constaté avant conception)

- **`User`** (`app/Models/User.php`) : `name`, `email`, `password`, `phone` (nullable), `role` (Admin/Editor/Member), `referral_code`, `referred_by`. Dashboard membre existant : `GET /mon-compte` (`MemberDashboardController::show`, middleware `auth,verified`), mise à jour de profil via `PATCH /mon-compte/profil`. **Aucune fonctionnalité de suppression de compte n'existe.**
- **`Donation`** : `donor_name`, `donor_email`, `donor_phone` (tous nullable), `amount`, `currency`, `channel`, `status`, `payload` (JSON brut du fournisseur de paiement). **Aucune clé étrangère vers `users`** — le rattachement à un membre se fait uniquement par égalité `donor_email === user.email` dans `MemberDashboardController::show()`. Les dons de non-membres sont totalement autonomes.
- **`Membership`** : `user_id` obligatoire, `cascadeOnDelete` déjà en place au niveau DB.
- **`Volunteer`** (candidature bénévole) : `full_name`, `email`, `phone`, `country`, `city`, `motivation`, `status`, `user_id` (nullable, `nullOnDelete`). Peut exister sans compte `User`.
- **`NewsletterSubscriber`** : `email`, `token`, `confirmed_at`, `unsubscribed_at`. Indépendant, pas de lien vers `User`.
- **`ContactMessage`** : `name`, `email`, `phone`, `subject`, `message`, `read_at`. Indépendant, pas de lien vers `User`.
- **Cookies** : driver de session `database`. Aucun tracker analytics/marketing tiers dans le code (pas de Google Analytics, GTM, Facebook Pixel). Seul le cookie de session applicatif Laravel existe, techniquement nécessaire et donc dispensé de consentement.
- **Cascades existantes** : `memberships.user_id` → cascade ; `referral_credits.*` → cascade ; `users.referred_by` → null ; `volunteers.user_id` → null ; `donations` → aucune cascade (pas de FK).

## Décisions de conception (validées avec l'utilisateur)

1. **Motivation** : bonnes pratiques et confiance des donateurs, pas de conformité légale stricte visée.
2. **Suppression de compte** : le compte `User` est réellement supprimé (nom/email/téléphone/mot de passe effacés). Les dons correspondants (rapprochés par `donor_email`) sont **anonymisés**, pas supprimés : `donor_name`/`donor_email`/`donor_phone` remplacés/vidés, mais `amount`/`currency`/`reference`/`status`/`paid_at`/`project_id` conservés pour la comptabilité et les statistiques de l'ONG. Par cohérence, une éventuelle candidature bénévole liée (`volunteers.user_id`) est anonymisée de la même façon (comble le trou laissé par la purge automatique, qui ne couvre que les candidatures rejetées — voir point 5). Newsletter et messages de contact ne sont **pas** touchés par la suppression d'un compte (consentements séparés, pas de lien fiable garanti).
3. **Bandeau cookies** : informatif simple, sans blocage de contenu ni gestion de préférences (aucun cookie non-essentiel n'existe aujourd'hui). Fermeture mémorisée par un cookie technique, lien vers la page de confidentialité.
4. **Export de données** : bouton dans `/mon-compte`, format JSON téléchargeable, périmètre = profil + dons rapprochés par email + adhésions.
5. **Rétention automatique** : purge programmée quotidienne — messages de contact traités depuis >12 mois, candidatures bénévoles **rejetées** depuis >24 mois, inscriptions newsletter jamais confirmées depuis >30 jours. Délais définis en config, pas en dur.

## Composants

### 1. Page de confidentialité

Réutilise le modèle `Page` existant (même mécanisme que `/a-propos` : RichEditor Filament, rendu public via `<x-safe-html :html="$page->body" />` — cf. le composant de sanitization HTML livré au sous-projet 1). Nouvelle route publique :

```php
Route::get('/confidentialite', [PageController::class, 'privacy'])->name('privacy');
```

`PageController::privacy()` récupère `Page::where('slug', 'confidentialite')->firstOrFail()`, sur le même modèle que `PageController::about()`. Un seeder (ou une migration de données) crée la page avec un contenu initial rédigé couvrant : données collectées par fonctionnalité (compte, don, adhésion, candidature bénévole, newsletter, contact), finalités, durées de conservation (reprenant les délais du point 5), droits de la personne (accès via export, suppression via `/mon-compte`), contact pour toute question (email de contact déjà affiché ailleurs sur le site via `Setting::current()`).

### 2. Bandeau cookies

Partial `resources/views/partials/cookie-notice.blade.php`, inclus dans `resources/views/layouts/public.blade.php` juste avant `</body>`. Affiché uniquement si le cookie `cookie_notice_dismissed` est absent. Contenu : phrase courte expliquant le cookie de session nécessaire + lien vers `/confidentialite` + bouton "J'ai compris" qui pose le cookie (`document.cookie = 'cookie_notice_dismissed=1; max-age=31536000; path=/'`) et masque le bandeau (`display: none` en JS, pas de rechargement de page). Zéro dépendance JS externe, cohérent avec le reste du site (préchargeur/menu déjà en vanilla JS).

### 3. Export de données personnelles

Route authentifiée :

```php
Route::get('/mon-compte/export', [MemberDashboardController::class, 'export'])->name('member.export');
```

`MemberDashboardController::export()` construit un tableau :

```php
[
    'profil' => $user->only(['name', 'email', 'phone', 'created_at']),
    'dons' => Donation::where('donor_email', $user->email)
        ->get(['reference', 'amount', 'currency', 'status', 'paid_at', 'created_at']),
    'adhesions' => $user->memberships()->get(['status', 'amount', 'currency', 'started_at', 'expires_at']),
]
```

Retourné via `response()->streamDownload(fn () => print(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)), 'mes-donnees-exister.json')`. Aucun champ sensible interne (`password`, `remember_token`, `payload` brut du fournisseur de paiement, `provider_reference`) n'est inclus.

### 4. Suppression de compte

Ajout dans `resources/views/member/dashboard.blade.php` d'une section "Zone dangereuse" avec un formulaire de confirmation (mot de passe + case à cocher "Je comprends que cette action est définitive"), sur le modèle Breeze standard. Route :

```php
Route::delete('/mon-compte', [MemberDashboardController::class, 'destroy'])->name('member.destroy');
```

`MemberDashboardController::destroy(Request $request)` :
1. Valide le mot de passe courant (`Auth::attempt` ou `Hash::check` contre l'utilisateur connecté).
2. Dans une transaction DB :
   - `Donation::where('donor_email', $user->email)->update(['donor_name' => 'Donateur anonymisé', 'donor_email' => null, 'donor_phone' => null])`.
   - `Volunteer::where('user_id', $user->id)->update(['full_name' => 'Bénévole anonymisé', 'email' => 'anonymise-'.Str::random(8).'@exister-anonymise.invalid', 'phone' => null, 'motivation' => null])` — l'email est remplacé par une valeur factice unique (pas `null`) car la colonne `email` est probablement contrainte `NOT NULL`/indexée ; à vérifier en implémentation contre la migration réelle.
   - `$user->delete()` (déclenche les cascades DB existantes sur `memberships`/`referral_credits`).
3. Déconnexion (`Auth::logout()`, invalidation de session) et redirection vers l'accueil avec message de confirmation.

### 5. Purge automatique des données expirées

Nouveau fichier `config/rgpd.php` :

```php
return [
    'retention' => [
        'contact_messages_months' => 12,
        'volunteers_rejected_months' => 24,
        'newsletter_unconfirmed_days' => 30,
    ],
];
```

Commande `app/Console/Commands/PurgeDonneesExpirees.php` (`php artisan rgpd:purge-donnees-expirees`) :

```php
ContactMessage::whereNotNull('read_at')
    ->where('read_at', '<', now()->subMonths(config('rgpd.retention.contact_messages_months')))
    ->delete();

Volunteer::where('status', VolunteerStatus::Rejected)
    ->where('updated_at', '<', now()->subMonths(config('rgpd.retention.volunteers_rejected_months')))
    ->delete();

NewsletterSubscriber::whereNull('confirmed_at')
    ->where('created_at', '<', now()->subDays(config('rgpd.retention.newsletter_unconfirmed_days')))
    ->delete();
```

Enregistrée dans `routes/console.php` : `Schedule::command('rgpd:purge-donnees-expirees')->daily();`.

## Gestion des erreurs

- Export sans authentification → redirection standard vers login (middleware `auth`).
- Suppression avec mauvais mot de passe → erreur de validation affichée sur le formulaire, aucune donnée modifiée.
- Suppression échouant en cours de transaction (ex. contrainte DB imprévue) → rollback complet via la transaction, aucun état partiel (dons anonymisés sans le compte supprimé, ou l'inverse).
- Purge sur une table vide ou sans ligne éligible → aucune erreur, requêtes no-op.

## Tests (PHPUnit, `RefreshDatabase`)

- `tests/Feature/Public/PrivacyPageTest.php` : `/confidentialite` répond 200 et affiche le contenu de la page ; le bandeau cookies est présent dans le HTML d'une page publique tant que le cookie n'est pas posé.
- `tests/Feature/MemberDataExportTest.php` : export contient profil + dons rapprochés + adhésions, exclut `password`/`payload`, redirige si non connecté.
- `tests/Feature/MemberAccountDeletionTest.php` : refuse sans le bon mot de passe (compte intact) ; après suppression réussie, `User` n'existe plus, dons correspondants anonymisés (PII vidée, montant/référence intacts), candidature bénévole liée anonymisée, abonnement newsletter au même email non touché, adhésion liée supprimée (cascade DB).
- `tests/Feature/PurgeDonneesExpireesTest.php` : chaque catégorie (contact/bénévole rejeté/newsletter non confirmée) purgée après son délai, conservée avant, et une ligne d'une autre catégorie (bénévole accepté, newsletter confirmée) jamais purgée.

## Hors périmètre (explicitement, YAGNI)

- Gestion de préférences cookies multi-catégories (rien à activer/désactiver aujourd'hui).
- Conformité légale stricte à un texte de loi précis (RGPD UE ou loi camerounaise n° 2010/012) — alignement de bonnes pratiques uniquement.
- Anonymisation/suppression des messages de contact ou abonnements newsletter au moment de la suppression d'un compte (pas de lien fiable garanti, consentements distincts).
- Garde-fou spécifique empêchant un compte Admin/Editor de se supprimer lui-même via `/mon-compte` (comportement identique pour tous les rôles ; la gestion des comptes admin reste possible via le panel Filament existant).
