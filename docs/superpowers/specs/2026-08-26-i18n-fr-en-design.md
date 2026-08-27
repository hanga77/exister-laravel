# i18n FR/EN — Spec de conception

**Sous-projet 4/4 de la Phase 6** (dernier — i18n FR/EN, SEO, accessibilité, RGPD, décomposée en sous-projets indépendants sur le modèle de la Phase 5bis).

## Contexte et motivation

Le site Exister est actuellement 100% en français, codé en dur dans les vues Blade : aucun fichier `lang/`, aucun usage de `__()`/`trans()`/`@lang` dans tout `resources/views` (0 occurrence sur 51 fichiers), `APP_LOCALE=fr` en `.env`. Ce chantier ajoute une version anglaise du site public pour toucher des donateurs et partenaires internationaux, en réutilisant le travail SEO déjà livré (sitemap, meta tags) plutôt que de le contredire.

C'est le sous-projet le plus large de la Phase 6 : il touche potentiellement les 51 vues Blade publiques. La complexité du *mécanisme* (routage, sélection de langue) reste volontairement petite ; l'essentiel de l'effort est la traduction elle-même du texte déjà écrit.

## État des lieux constaté avant conception

- `config/app.php` : `locale`/`fallback_locale` lisent `APP_LOCALE`/`APP_FALLBACK_LOCALE` (`.env` actif : `fr`/`fr` ; `.env.example` : `en`/`en`).
- Aucun middleware de locale, aucun dossier `app/Http/Middleware/`, aucune notion de langue nulle part dans `app/`.
- `routes/web.php` : 31 routes, toutes déclarées au même niveau (aucun `Route::prefix()`/`Route::group()`), URLs déjà en français (`/projets`, `/actualites`, `/evenements`, `/orphelinats`, `/galerie`, `/a-propos`, `/faire-un-don`, `/devenir-benevole`, `/mon-compte`, etc.).
- `bootstrap/app.php` (pas de `Kernel.php`, structure standard Laravel 12) : un seul appel middleware existant (`validateCsrfTokens(except: ['webhooks/*'])`) — aucun groupe/alias personnalisé encore enregistré.
- `resources/views/partials/header.blade.php` (34 lignes) : nav desktop avec 8 liens texte en dur, bloc `@auth`/`@else`, aucun sélecteur de langue — emplacement naturel pour l'ajouter.
- Répartition du texte statique par dossier de vues : `pages/` (7 fichiers, ~222 lignes, le plus dense en texte statique), `donations/create.blade.php` (163 lignes, le plus long du repo), `member/dashboard.blade.php` (150 lignes), `home.blade.php` (125 lignes), `auth/` (Breeze standard, 5 fichiers), `partials/` (header/footer/cookie-notice), `layouts/` (guest/public). Les vues `projects/`, `posts/`, `events/`, `centers/`, `gallery/` sont majoritairement pilotées par du contenu DB (peu de texte statique hors labels UI).
- Aucun package d'i18n dans `composer.json` (ni `mcamara/laravel-localization`, ni `spatie/laravel-translatable`, ni équivalent).

## Décisions de conception (validées avec l'utilisateur)

1. **Mécanisme d'URL** : préfixe `/en/...` pour l'anglais, français à la racine sans préfixe (aucune URL existante ne change). Choisi plutôt qu'un switch en session/cookie sans changement d'URL, pour que chaque langue soit indexable séparément par Google — cohérent avec le sitemap/meta tags déjà livrés au sous-projet SEO.
2. **Slugs d'URL identiques dans les deux langues** : `/en/projets`, `/en/a-propos`, jamais `/en/projects`, `/en/about`. Ce choix supprime le besoin d'une table de correspondance slug FR/EN par route et permet d'envelopper les 31 routes existantes dans un seul groupe à préfixe optionnel, sans dupliquer une seule définition de route.
3. **Aucune détection de langue automatique** : `/` (racine, sans préfixe) affiche **toujours** le français, y compris pour un visiteur revenant après avoir déjà basculé en anglais lors d'une visite précédente. Aucun cookie, aucune détection d'en-tête `Accept-Language`, aucune redirection. Seule l'URL pilote la langue.
4. **Contenu rédigé par les admins jamais traduit** : descriptions de projets, corps d'articles, descriptions d'événements/orphelinats, texte des pages (`Page::body`) restent toujours en français quelle que soit la langue active. Seuls les textes fixes de l'interface (menus, boutons, labels, titres de section) sont bilingues.
5. **Emails transactionnels toujours en français** (confirmation de don, d'adhésion, notifications bénévolat, campagnes newsletter) — même logique que le point 4, cohérent avec "le contenu édité par les admins reste français".
6. **Panel Filament admin non traduit** : reste 100% français, aucun impact sur ce chantier.
7. **Périmètre complet** : les 51 vues Blade publiques (layout, partials, accueil, pages liste/fiche, don, bénévolat, contact, à propos, confidentialité, espace membre, auth) ont leur texte statique enveloppé dans `__()`, pas seulement l'infrastructure et les pages principales.

## Composants

### 1. Middleware `SetLocale`

Nouveau fichier `app/Http/Middleware/SetLocale.php`. Lit le paramètre de route `{locale}` (présent uniquement si le préfixe `/en/` a matché la route, sinon absent) :

```php
public function handle(Request $request, Closure $next): Response
{
    $locale = $request->route('locale') ?? 'fr';

    App::setLocale($locale);

    if ($locale === 'en') {
        URL::defaults(['locale' => 'en']);
    }

    return $next($request);
}
```

L'appel à `URL::defaults()` est essentiel, pas cosmétique : c'est lui qui rend tous les liens internes du site (nav, boutons, cartes de projets, formulaires — chaque appel `route('xxx')` existant dans les 51 vues, jamais modifié individuellement) automatiquement conscients de la langue courante. Sans ça, `{locale?}` étant optionnel, chaque `route('projects.index')` généré sur une page anglaise omettrait silencieusement le paramètre `locale` et renverrait vers `/projets` (français) au lieu de `/en/projets` — un visiteur anglophone perdrait sa langue dès son premier clic. En liant `locale => 'en'` comme valeur par défaut pour la durée de la requête, chaque `route()` l'inclut automatiquement, sans qu'aucun des 31 appels de route existants dans les vues n'ait besoin d'être touché. Sur une page française, aucun défaut n'est lié (le paramètre reste simplement absent, comportement déjà correct aujourd'hui).

Enregistré dans `bootstrap/app.php` via `$middleware->web(append: [SetLocale::class])`.

### 2. Groupe de routes à préfixe optionnel

Dans `routes/web.php`, l'intégralité des 31 routes existantes (déjà déclarées, contenu inchangé) est enveloppée dans :

```php
Route::prefix('{locale?}')->where(['locale' => 'en'])->group(function () {
    // ... les 31 Route::get/post/patch/delete existantes, absolument inchangées ...
});
```

`{locale?}` optionnel + contrainte `where` sur la seule valeur `'en'` : `/projets` continue de matcher (locale absent → `SetLocale` retombe sur `'fr'`), `/en/projets` matche aussi (locale = `'en'`), et toute autre valeur (`/de/projets`) ne matche aucune route (404 naturel, pas de locale invalide possible). Le `require __DIR__.'/auth.php';` (routes Breeze : connexion, inscription, réinitialisation de mot de passe, vérification d'email) est déplacé à l'intérieur de ce même groupe, pour que ces pages profitent aussi du préfixe `/en/` — cohérent avec la décision 7 (site public complet traduit) : les 5 vues `resources/views/auth/*.blade.php` et `resources/views/member/dashboard.blade.php` font partie des 51 vues à traduire, donc leurs routes doivent être atteignables sous `/en/` comme le reste du site.

### 3. Stockage des traductions

Fichier unique `lang/en.json` (Laravel supporte nativement ce mode : la clé est le texte source, ici le français déjà écrit dans les vues). Exemple :

```json
{
    "Nos projets": "Our projects",
    "Faire un don": "Donate",
    "Connexion": "Log in"
}
```

Chaque texte statique dans les 51 vues concernées est enveloppé : `Nos projets` devient `{{ __('Nos projets') }}`. Aucune clé symbolique à inventer/organiser — le français reste la référence, l'anglais un fichier plat à côté. `__('Une chaîne absente du JSON')` retourne la chaîne elle-même (comportement natif Laravel), donc un oubli de traduction affiche du français en anglais plutôt qu'une erreur ou une clé brute — dégradation silencieuse acceptable pour ce chantier.

Les messages générés par les contrôleurs (flash de session, ex. `->with('status', 'Votre compte a été supprimé.')` dans `MemberDashboardController`) suivent la même règle que le texte des vues : ce sont des textes d'interface, pas du contenu édité par un admin, donc ils sont eux aussi enveloppés (`__('Votre compte a été supprimé.')`) et ajoutés à `lang/en.json`.

### 4. Sélecteur de langue

Ajouté dans `resources/views/partials/header.blade.php`. Calcule l'URL équivalente dans l'autre langue à partir de la route courante (nom + paramètres), pas par manipulation de chaîne sur le path — robuste aux paramètres de route model binding (`{project:slug}` etc.) :

```blade
@php
    $currentRouteName = request()->route()?->getName();
    $currentParams = request()->route()?->parameters() ?? [];
    $frenchUrl = $currentRouteName ? route($currentRouteName, [...$currentParams, 'locale' => null]) : url('/');
    $englishUrl = $currentRouteName ? route($currentRouteName, [...$currentParams, 'locale' => 'en']) : url('/en');
@endphp
<a href="{{ $frenchUrl }}" class="{{ app()->getLocale() === 'fr' ? 'font-semibold' : '' }}">FR</a>
<a href="{{ $englishUrl }}" class="{{ app()->getLocale() === 'en' ? 'font-semibold' : '' }}">EN</a>
```

(Le code exact du calcul d'URL et son intégration visuelle seront précisés dans le plan d'implémentation ; ce bloc illustre le principe : passer `locale` explicitement dans les paramètres de route pour reconstruire l'URL dans l'autre langue.)

### 5. Balises hreflang (bonus SEO)

Dans `layouts/public.blade.php`, réutilise le même calcul d'URL que le sélecteur pour ajouter :

```blade
<link rel="alternate" hreflang="fr" href="{{ $frenchUrl }}">
<link rel="alternate" hreflang="en" href="{{ $englishUrl }}">
```

Cohérent avec le sous-projet SEO déjà livré (meta tags, sitemap) — indique à Google que les deux URLs sont des versions linguistiques de la même page, évite tout risque de contenu dupliqué perçu.

## Gestion des erreurs

- URL avec un segment de locale invalide (`/de/projets`, `/xx/...`) : 404 naturel, la contrainte `where(['locale' => 'en'])` du groupe de routes ne matche que `'en'`.
- Chaîne de traduction absente de `lang/en.json` : Laravel retourne la clé elle-même (le texte français) — dégradation silencieuse, pas d'erreur, pas de clé technique brute affichée.
- Route sans nom (cas théoriquement inexistant sur ce site, toutes les routes publiques sont nommées) : le sélecteur retombe sur `url('/')`/`url('/en')` plutôt que de lever une exception.

## Tests (PHPUnit, `RefreshDatabase` si besoin de données)

- `tests/Feature/Public/LocaleTest.php` : `/` répond 200 et affiche un texte français connu ; `/en` (accueil anglais) répond 200 et affiche le texte anglais équivalent ; une locale invalide (`/de`) répond 404 ; au moins 3-4 routes publiques représentatives (liste projets, fiche projet avec slug, page à propos, formulaire de don) testées sous leur variante `/en/...` avec assertion sur un texte anglais clé.
- `tests/Feature/Public/LanguageSwitcherTest.php` : sur une page française (ex. `/projets/{slug}`), le lien "EN" du header pointe bien vers `/en/projets/{même-slug}` (pas une URL générique — prouve que le sélecteur préserve les paramètres de route) ; sur l'équivalent anglais, le lien "FR" pointe bien vers `/projets/{slug}` sans préfixe.
- Test de non-régression : le contenu issu de la base (ex. `Project::description`) reste identique (en français) que la page soit visitée en `/projets/{slug}` ou `/en/projets/{slug}` — confirme que seul le texte statique de l'interface change, jamais le contenu édité par les admins.

## Hors périmètre (explicitement, YAGNI)

- Traduction du contenu rédigé par les admins (descriptions, articles, pages) — reste toujours en français (décision 4).
- Traduction des emails transactionnels et campagnes newsletter — reste toujours en français (décision 5).
- Traduction du panel Filament admin — reste toujours en français (décision 6).
- Détection automatique de la langue du navigateur ou mémorisation par cookie d'un choix précédent — `/` reste toujours en français, sans exception (décision 3).
- Slugs d'URL traduits — restent identiques dans les deux langues (décision 2).
- Ajout d'une troisième langue ou d'un mécanisme générique multi-langues au-delà de FR/EN — la contrainte `where(['locale' => 'en'])` est volontairement figée sur une seule valeur, pas une liste extensible.
