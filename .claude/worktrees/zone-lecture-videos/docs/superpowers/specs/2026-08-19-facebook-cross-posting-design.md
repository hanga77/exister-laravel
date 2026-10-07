# Publication croisée Facebook des activités (design)

## Contexte

Demande utilisateur mi-parcours Phase 5 (voir mémoire projet) : quand une `Activity` (activité menée/à mener par un centre) est prête, l'admin doit pouvoir la publier sur la page Facebook de l'association sans ressaisir le contenu. Le modèle `Activity` actuel n'a pas de notion de « publication » — juste un statut `ActivityStatus` (À mener / Menée), un titre, une description et une galerie de photos (Spatie MediaLibrary).

## Périmètre

Publication manuelle, déclenchée par un admin depuis Filament, d'une `Activity` existante vers la page Facebook de l'association via l'API Graph de Meta. Hors périmètre : publication automatique, édition/suppression du post depuis l'admin après coup, republication, personnalisation du texte au moment de la publication.

## 1. Déclencheur & action admin

Pas de champ « publiée » automatique. Un bouton `Action::make('publishToFacebook')` (« Publier sur Facebook ») apparaît dans `ActivitiesTable`, visible uniquement tant que `facebook_published_at` est `null`. L'admin clique quand il le décide (`requiresConfirmation()`), sur le même modèle que l'action « Envoyer » des campagnes newsletter (`app/Filament/Resources/NewsletterCampaigns/Tables/NewsletterCampaignsTable.php`).

## 2. Service Facebook Graph

Nouveau `App\Services\Facebook\FacebookGraphService`, même style que `App\Services\Payments\PayPalGateway` : constructeur lisant `config('services.facebook.page_id')` / `config('services.facebook.page_access_token')` (nouvelles clés dans `config/services.php`, alimentées par `FACEBOOK_PAGE_ID` / `FACEBOOK_PAGE_ACCESS_TOKEN` en `.env` — même emplacement que les identifiants CamPay/PayPal, pas de champ admin).

```php
public function publishActivity(Activity $activity): string // retourne l'ID du post Facebook créé
```

- Texte du post : `"{$activity->title}\n\n{$activity->description}"` (description omise si vide).
- Si `$activity->getFirstMediaUrl('gallery')` est non vide (déjà une URL publiquement accessible aujourd'hui, utilisée sur les pages publiques) : `POST https://graph.facebook.com/v19.0/{page-id}/photos` avec `url` (l'URL de la photo) et `caption` (le texte ci-dessus).
- Sinon : `POST https://graph.facebook.com/v19.0/{page-id}/feed` avec `message` (le texte ci-dessus).
- Les deux appels passent `access_token` en paramètre.
- Si `$response->successful()` est faux : lève une `RuntimeException` avec le corps de la réponse, même convention que `PayPalGateway`.
- Si succès : retourne l'ID du post (`post_id` pour `/photos`, `id` pour `/feed`).

## 3. Persistance & retour admin

Migration ajoutant à `activities` : `facebook_post_id` (string, nullable), `facebook_published_at` (timestamp, nullable).

L'action Filament :
- Succès : appelle `FacebookGraphService::publishActivity()`, enregistre `facebook_post_id` et `facebook_published_at = now()`, affiche `Notification::make()->success()`.
- Échec (`RuntimeException` catchée) : n'écrit rien en base (`facebook_published_at` reste `null`, le bouton reste visible pour réessayer), affiche `Notification::make()->danger()` avec le message d'erreur — pas de log silencieux, l'échec est immédiatement visible dans l'admin.

Si `FACEBOOK_PAGE_ID`/`FACEBOOK_PAGE_ACCESS_TOKEN` ne sont pas configurés, le bouton reste visible et l'appel échoue proprement via la même notification d'erreur — pas de détection de configuration manquante en amont (YAGNI pour cette v1, ces identifiants seront configurés après coup par l'utilisateur).

## Tests

- `FacebookGraphServiceTest` (`Http::fake()`) : publication avec photo → requête vers `/{page-id}/photos` avec `url`/`caption` corrects ; sans photo → requête vers `/{page-id}/feed` avec `message` ; réponse API en échec → `RuntimeException`.
- `ActivityFacebookPublishTest` (Filament, `Livewire::test` + `callTableAction`) : publication réussie renseigne `facebook_post_id`/`facebook_published_at` ; action invisible une fois publiée ; échec (`Http::fake` en erreur) laisse les colonnes à `null` et le bouton visible.
