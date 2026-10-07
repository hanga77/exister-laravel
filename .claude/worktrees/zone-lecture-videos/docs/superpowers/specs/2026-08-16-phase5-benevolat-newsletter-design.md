# Phase 5 — Candidature bénévole & newsletter (design)

## Contexte

Les tables `volunteers` et `newsletter_subscribers`, leurs modèles Eloquent et leurs ressources Filament (CRUD admin) existent depuis la Phase 1, mais aucun flux public n'a jamais été construit : `/devenir-benevole` affiche une page d'attente (`pages.coming-soon`), et il n'existe aucun moyen de s'inscrire à la newsletter. Cette phase construit les deux flux publics ainsi que l'envoi de campagnes newsletter depuis l'admin.

Priorité confirmée par l'utilisateur (voir mémoire projet) : Phase 5 avant la publication croisée Facebook et la Phase 6 (i18n/SEO/RGPD).

## Périmètre

1. Candidature bénévole publique (invité, sans compte).
2. Inscription newsletter en double opt-in (invité, sans compte) + désabonnement.
3. Envoi de campagnes newsletter depuis Filament (composition simple, sans programmation ni tracking).

Hors périmètre (actés explicitement) : création de compte utilisateur pour les bénévoles, génération d'un `member_code`, programmation différée des campagnes, tracking d'ouverture/clic.

## 1. Candidature bénévole

- Formulaire public sur `/devenir-benevole` (remplace `pages.coming-soon` pour cette route), ouvert à tout visiteur — pas de compte requis.
- Champs : `full_name`, `email`, `phone` (optionnel), `country` (optionnel), `city` (optionnel), `motivation` (optionnel), alignés sur la migration `volunteers` existante.
- `VolunteerController::store()` valide les champs, crée un `Volunteer` avec `status = pending`, redirige avec un message flash de succès — même pattern que `PageController::contactStore()`.
- Pas de déduplication : un même email peut soumettre plusieurs candidatures. L'admin les traite toutes dans `VolunteerResource` (déjà scaffoldé).
- Quand l'admin change le statut vers `approved` ou `rejected` dans Filament, un observer sur `Volunteer` déclenche l'envoi d'un email au candidat :
  - `App\Mail\VolunteerApproved` (vue `emails.volunteer-approved`)
  - `App\Mail\VolunteerRejected` (vue `emails.volunteer-rejected`)
  - Les deux suivent le pattern `Queueable` de `App\Mail\MembershipConfirmed`.
- Le champ `member_code` reste inutilisé (dette assumée, déjà actée avec l'utilisateur — pas de génération de code dans cette phase).
- Route `POST /devenir-benevole` protégée par le middleware `throttle` (même pattern que les autres formulaires publics).

## 2. Newsletter — inscription & double opt-in

- Formulaire compact (champ email) dans `resources/views/partials/footer.blade.php`, visible sur toutes les pages publiques.
- `NewsletterController::store()` :
  - Si l'email n'existe pas encore dans `newsletter_subscribers` : crée l'enregistrement avec un `token` (`Str::random(64)`).
  - Si l'email existe déjà avec `unsubscribed_at` renseigné : réinitialise `unsubscribed_at = null` et régénère un nouveau `token` (empêche un ancien lien de désabonnement de rester valide sur le nouveau cycle).
  - Si l'email existe déjà et est actif (`unsubscribed_at` null) : pas de doublon, redirection avec message neutre (ex. « Vous êtes déjà inscrit·e »), sans révéler si l'email était confirmé ou non.
  - Envoie `App\Mail\NewsletterConfirmation` (lien signé vers `newsletter.confirm`).
- `NewsletterController::confirm(string $token)` (`GET /newsletter/confirmer/{token}`) : trouve l'abonné par token, fixe `confirmed_at` s'il n'est pas déjà renseigné, affiche une page de remerciement. Token inconnu → 404.
- `NewsletterController::unsubscribe(string $token)` (`GET /newsletter/desabonnement/{token}`) : fixe `unsubscribed_at`, affiche une page de confirmation. Token inconnu → 404. Ce lien est inséré en pied de chaque email de campagne.
- Seuls les abonnés avec `confirmed_at` non null ET `unsubscribed_at` null sont éligibles aux campagnes.
- Route `POST /newsletter` protégée par `throttle`.

## 3. Newsletter — envoi de campagnes (admin)

- Nouveau modèle + migration `NewsletterCampaign` : `subject` (string), `body` (text/HTML, RichEditor), `sent_at` (nullable timestamp), `recipients_count` (nullable integer).
- Nouvelle ressource Filament `NewsletterCampaignResource` :
  - Création/édition : formulaire `subject` + `body`, autorisé uniquement tant que `sent_at` est null (brouillon).
  - Action "Envoyer" : visible uniquement sur les campagnes non envoyées, avec confirmation modale affichant le nombre d'abonnés confirmés actifs ciblés.
  - Liste : historique (objet, statut brouillon/envoyée, date d'envoi, nombre de destinataires), triable. Une campagne envoyée n'est plus éditable.
- `SendNewsletterCampaignJob` (queued, `QUEUE_CONNECTION=database` déjà configuré) :
  - Récupère tous les `NewsletterSubscriber` avec `confirmed_at` non null et `unsubscribed_at` null.
  - Envoie `App\Mail\NewsletterCampaignMail` à chacun, avec le lien de désabonnement propre au destinataire (basé sur son `token`) injecté en pied de mail.
  - Attrape les exceptions par destinataire individuellement (log, continue) plutôt que d'interrompre l'envoi complet.
  - À la fin, fixe `sent_at = now()` et `recipients_count` sur la campagne.

## Cas limites & sécurité

- Candidatures dupliquées : autorisées, pas de dédup (cas rare, complexité non justifiée).
- Réabonnement après désabonnement : token régénéré (voir §2).
- Token invalide/inconnu (confirmation ou désabonnement) : réponse 404, aucune fuite d'information sur l'existence d'un email en base.
- Rate limiting : `throttle` sur les deux routes POST publiques (`volunteer.store`, `newsletter.store`), cohérent avec le correctif Phase 4 sur les autres formulaires.
- Échec d'envoi individuel dans une campagne : catché par destinataire, logué, n'interrompt pas le reste de l'envoi.

## Tests (PHPUnit, `tests/Feature`)

- `VolunteerApplicationTest` : soumission valide crée l'enregistrement + redirige avec message ; validation rejette email manquant/invalide ; changement de statut admin déclenche le bon mail (`Mail::fake()` + assertions approved/rejected).
- `NewsletterSubscriptionTest` : inscription crée l'abonné + envoie l'email de confirmation ; confirmation via token valide fixe `confirmed_at` ; token invalide → 404 ; désabonnement fixe `unsubscribed_at` ; réabonnement après désabonnement régénère le token et redevient inscriptible.
- `NewsletterCampaignTest` : l'envoi ne cible que les abonnés `confirmed_at` non null et `unsubscribed_at` null ; `sent_at`/`recipients_count` correctement renseignés après envoi ; une campagne déjà envoyée n'est plus éditable.
