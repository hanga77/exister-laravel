# Zone de lecture des vidéos (design)

## Contexte

Demande utilisateur formulée pendant un test du site public : « n'oublie pas de faire une zone de lecture des vidéos ». Aujourd'hui, aucun modèle du projet n'accepte de vidéo — tous les champs `SpatieMediaLibraryFileUpload` de galerie sont restreints aux images (`->image()`), et il n'existe aucun lecteur vidéo dans l'application.

## Périmètre

Ajouter une vidéo (lien externe YouTube/Vimeo **ou** fichier uploadé, au choix de l'admin) sur les fiches `Project`, `Center` et `Activity`, avec un lecteur unifié, et faire remonter la vidéo d'un `Center` dans la Galerie publique aux côtés de ses photos.

Hors périmètre : galerie vidéo multi-fichiers par fiche (une seule vidéo par fiche), remontée des vidéos de Projet/Activité dans la Galerie publique (elle n'a aujourd'hui aucune notion de filtrage par projet), lecteur vidéo custom (on s'appuie sur les lecteurs natifs YouTube/Vimeo/HTML5).

## 1. Données & admin

Sur `Project`, `Center` et `Activity` :
- Nouvelle colonne `video_url` (string, nullable) — lien YouTube/Vimeo.
- Nouvelle collection MediaLibrary `video` en `singleFile()` — fichier vidéo uploadé.

Un seul des deux est renseigné à la fois ; l'admin choisit lequel remplir, pas de champ toggle supplémentaire (simplicité, cohérent avec le reste de l'admin qui fait confiance à l'utilisateur authentifié).

Dans les formulaires Filament des trois ressources (`ProjectForm`, `CenterForm`, `ActivityForm`), ajout à côté du champ galerie photo existant :
- `TextInput::make('video_url')->label('Lien vidéo (YouTube/Vimeo)')->url()`
- `SpatieMediaLibraryFileUpload::make('video')->label('Vidéo (fichier)')->collection('video')->acceptedFileTypes(['video/mp4', 'video/quicktime'])`

## 2. Lecteur & affichage

Nouveau partial Blade `resources/views/partials/video-player.blade.php`, appelé avec deux variables optionnelles : `$videoUrl` (lien externe) et `$videoFileUrl` (URL du fichier uploadé, via `getFirstMediaUrl('video')`).

Logique de rendu :
- Si `$videoUrl` est présent : extraction de l'ID YouTube (`watch?v=`, `youtu.be/`) ou Vimeo par regex simple (pas de dépendance externe), puis `<iframe>` embarqué pointant vers l'URL d'embed correspondante (`https://www.youtube.com/embed/{id}` ou `https://player.vimeo.com/video/{id}`).
- Si l'extraction échoue (lien mal formé/non reconnu) ou si `$videoUrl` est absent : pas d'iframe cassé — on passe au cas suivant.
- Sinon si `$videoFileUrl` est présent : `<video controls>` HTML5 natif pointant vers ce fichier.
- Sinon : le partial ne rend rien.

Emplacements :
- **Fiches Projet et Centre** (`resources/views/projects/show.blade.php`, `resources/views/centers/show.blade.php`) : le partial est inclus juste après la galerie photo existante, en pleine largeur.
- **Activités** : pas de page dédiée aujourd'hui (affichées en liste titre + date dans la fiche Centre, `resources/views/centers/show.blade.php`). Pour ne pas alourdir cette liste, chaque activité disposant d'une vidéo affiche un lien « ▶ Voir la vidéo » ; le partial ne s'affiche qu'au clic (déplié sous l'élément de liste correspondant), pas de lecteur intégré par défaut.

## 3. Galerie publique (/galerie)

`GalleryController::index()` reste organisé comme aujourd'hui (filtré par centre + donateurs). Quand un centre est sélectionné, sa vidéo (si présente) apparaît mélangée à ses photos dans la grille existante, avec un badge ▶ distinctif sur la vignette pour la différencier au clic (ouvre le partial `video-player`). Les vidéos de Projet et d'Activité ne remontent pas dans la Galerie.

## 4. Cas limites & tests

- Lien mal formé ou non reconnu (ni YouTube ni Vimeo) : le champ `video_url` reste enregistré tel quel en base ; le partial ne tente pas de rendre l'iframe s'il n'a pas pu extraire un ID valide.
- Tests Feature :
  - Parsing d'URL : `watch?v=`, `youtu.be/`, lien Vimeo classique → bon ID extrait ; lien mal formé → aucun ID extrait.
  - Fiche Projet/Centre affiche le lecteur si `video_url` ou fichier vidéo présent, n'affiche rien si les deux sont absents.
  - Galerie affiche le badge vidéo sur la vignette du centre actif quand `video_url` ou fichier vidéo est présent.
