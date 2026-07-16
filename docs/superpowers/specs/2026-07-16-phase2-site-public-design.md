# Phase 2 — Site public Exister — Design

## Objectif

Construire le site public (visiteurs) consommant les modèles déjà en place depuis la Phase 1 : `Page`, `Project`, `ProjectUpdate`, `Post`, `Event`, `Center`, `Activity`, `TeamMember`, `Testimonial`, `Partner`, `DonorGalleryImage`, `Setting`, `ContactMessage`. Le back-office (Filament) et les modèles existent déjà et ne changent pas dans cette phase — Phase 2 est uniquement la couche de présentation publique.

Hors périmètre (phases suivantes du plan en 6 phases) :
- Paiement réel des dons (Monetbil/PayPal, webhooks) — Phase 3.
- Formulaire de candidature bénévole avec adhésion payante, espace membre, parrainage actif, newsletter double opt-in — Phase 4.
- i18n FR/EN, SEO avancé (schema.org, sitemap), accessibilité WCAG, RGPD — Phase 5.
- Migration des données de l'ancien site, mise en production — Phase 6.

Les pages `/faire-un-don` et `/devenir-benevole` de cette phase sont volontairement de simples pages d'attente (« bientôt disponible ») avec les coordonnées de contact — pas de formulaire de paiement ni de candidature.

## Architecture

- Contrôleurs Laravel classiques + vues Blade. Pas de Livewire/Volt côté public (site majoritairement en lecture ; Livewire reste réservé à l'admin Filament).
- Tailwind CSS, respectant la charte graphique déjà définie (`docs/charte-graphique.md`) : bleu primaire `#4064c2`, bleu nuit `#032e42`, fond doux `#dce3f5`, accent `#ffd600`, police Epilogue.
- Un layout Blade commun (`resources/views/layouts/public.blade.php`) fournissant header (logo + nom du site + navigation) et footer (coordonnées + réseaux sociaux + liens rapides), tous deux alimentés par `Setting::current()`.
- La page galerie filtrée utilise un paramètre de requête simple (`?filtre=<slug-de-centre>` ou `?filtre=donateurs`) traité côté contrôleur — pas de JS de framework, un simple set de liens/onglets qui rechargent la page avec le filtre choisi.
- Listes paginées avec `->paginate(12)` (ou équivalent), vue de pagination Tailwind par défaut de Laravel.
- Toutes les requêtes publiques ne montrent que du contenu publié : `Project::published()`, `Post::published()`, événements avec `starts_at` passé le filtre approprié, `Center`/`TeamMember`/`Testimonial`/`Partner`/`DonorGalleryImage` filtrés sur leurs colonnes `is_published` respectives (déjà existantes sur ces modèles).

## Pages et routes

| Route | Contrôleur | Contenu |
|---|---|---|
| `GET /` | `HomeController@index` | Hero + CTA (dons/bénévolat), bloc statistiques réelles (réutilise la même logique que `ExisterStatsWidget` : fonds collectés, projets en cours, orphelinats, résidents, bénévoles), extrait de la page `a-propos` (premier paragraphe `<p>` du corps HTML, extrait via une fonction utilitaire qui prend le texte avant la première fermeture `</p>`), les 3 projets `Ongoing` les plus récemment mis à jour (avec avancement %), les 3 dernières actualités publiées (`published_at` desc), les 3 derniers témoignages publiés (`created_at` desc), logos partenaires, aperçu de l'équipe dirigeante (`TeamMember::where('is_leadership', true)`) |
| `GET /a-propos` | `PageController@about` | Corps de la page `Page::where('slug','a-propos')`, puis section équipe : responsables (`is_leadership=true`) affichés en premier, puis le reste de l'équipe publiée |
| `GET /projets` | `ProjectController@index` | Liste paginée des projets publiés, avec statut et avancement (collecté/objectif) |
| `GET /projets/{slug}` | `ProjectController@show` | Détail : image phare + galerie, description, statut, avancement, centres liés (`$project->centers`), mises à jour (`$project->updates`, triées par date) |
| `GET /actualites` | `PostController@index` | Liste paginée des articles publiés (actualités + annonces), les épinglés (`is_pinned`) en tête |
| `GET /actualites/{slug}` | `PostController@show` | Détail article : image mise en avant + galerie, contenu |
| `GET /evenements` | `EventController@index` | Liste des événements, regroupés par statut (à venir / en cours / passés, via l'accesseur `status` déjà existant) |
| `GET /evenements/{slug}` | `EventController@show` | Détail événement |
| `GET /orphelinats` | `CenterController@index` | Liste des centres publiés (nom, ville, effectif, photo de couverture = première image de la galerie) |
| `GET /orphelinats/{slug}` | `CenterController@show` | Détail centre : galerie complète, projets liés (`$center->projects`), activités (`$center->activities`, groupées menées/à mener via `ActivityStatus`) |
| `GET /galerie` | `GalleryController@index` | Page unique : filtre par centre ou « donateurs » via query string ; affiche soit la galerie du centre sélectionné, soit les `DonorGalleryImage` publiées |
| `GET /contact`, `POST /contact` | `ContactController@show/@store` | Formulaire → crée un `ContactMessage` (modèle déjà existant) |
| `GET /faire-un-don` | `PageController@donate` | Page d'attente statique + coordonnées de contact (`Setting::current()`) |
| `GET /devenir-benevole` | `PageController@volunteer` | Page d'attente statique + coordonnées de contact |

## Flux de données par page

Chaque contrôleur reste fin : une requête Eloquent (avec eager loading des relations média/centres/activités nécessaires) puis passage direct à la vue. Aucune nouvelle logique métier — tout le calcul (ex. `collectedAmount()`, `Activity::status`) existe déjà sur les modèles.

## Tests

Un test de fumée par page publique (`tests/Feature/Public/*Test.php`) : la page répond 200 et affiche le contenu attendu pour un jeu de données donné (même discipline que les tests admin de la Phase 1 — assertions sur du contenu réel, pas de mocks). Le formulaire de contact a un test dédié vérifiant la création du `ContactMessage` et la validation des champs requis. Les pages filtrées (galerie) ont un test par valeur de filtre.

## Composants de layout

- `layouts/public.blade.php` : structure HTML commune, meta de base, inclusion Tailwind compilé.
- `partials/header.blade.php` : logo (`Setting::current()->getFirstMediaUrl('logo')`), nom du site, navigation principale (Accueil, Projets, Actualités, Événements, Orphelinats, Galerie, À propos, Contact), CTA « Faire un don ».
- `partials/footer.blade.php` : coordonnées (`contact_email`, `contact_phone`, `address`), lien Facebook/WhatsApp, liens rapides, copyright.
- `components/project-card.blade.php`, `components/post-card.blade.php`, `components/center-card.blade.php` : composants Blade réutilisables entre listes et accueil.
