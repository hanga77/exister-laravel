# Phase 3 — Paiements réels pour les dons — Design

## Objectif

Remplacer les pages d'attente `/faire-un-don` (« bientôt disponible ») construites en Phase 2 par un vrai parcours de don, avec paiement réel via deux prestataires :
- **Monetbil** (mobile money, XAF) — prestataire principal pour des donateurs basés au Cameroun.
- **PayPal** (carte/PayPal) — prestataire secondaire.

Séquencement : Monetbil est implémenté et fonctionnel en premier ; PayPal est ajouté ensuite dans la même phase, sur la même architecture.

`/devenir-benevole` reste une page d'attente — le vrai formulaire de candidature bénévole est prévu en Phase 4, hors périmètre ici.

## Contrainte technique actée : recevabilité récurrente

Monetbil n'expose pas d'API de prélèvement récurrent — chaque paiement mobile money exige une validation manuelle du donateur sur son téléphone. Un don « récurrent » via Monetbil se traduit donc par : un `DonationPledge` (engagement) créé une fois, puis un **rappel mensuel par email** contenant un nouveau lien de paiement Monetbil que le donateur doit valider chaque mois. PayPal, lui, gère un vrai abonnement auto-renouvelé (API Subscriptions) : une fois approuvé, les prélèvements suivants sont automatiques et notifiés par webhook, sans action du donateur.

## Décision de sécurité fondatrice

L'ancien code (`Exister/monetbil-php-master`, `dons.php`) faisait confiance au statut de paiement renvoyé directement par le client/webhook, permettant à quiconque de falsifier un don réussi. Phase 3 corrige structurellement ce défaut : **aucun statut de paiement n'est jamais accepté sans une vérification serveur-à-serveur avec le prestataire** :
- Monetbil : vérifier la signature MD5 du webhook (secret + paramètres concaténés, comme le fait déjà `Monetbil::checkSign()` dans l'ancien SDK), **puis** appeler `POST https://api.monetbil.com/payment/v1/checkPayment` pour obtenir le statut réel avant de modifier un `Donation`.
- PayPal : vérifier chaque événement webhook via l'API de vérification de signature de PayPal (`/v1/notifications/verify-webhook-signature`) avant de le traiter.

## Architecture

Intégration HTTP directe via le client `Http` de Laravel, sans SDK tiers lourd — cohérent avec le style déjà établi dans le projet (ex. `App\Support\OrganizationStats`). Deux classes de service :
- `App\Services\Payments\MonetbilGateway` : construit l'URL du widget de paiement (montant, devise, référence, signature), vérifie la signature d'un webhook entrant, et appelle `checkPayment`.
- `App\Services\Payments\PayPalGateway` : obtient un jeton OAuth2 (client credentials), crée une commande (Orders API v2) ou un abonnement (Subscriptions API v1), et vérifie la signature d'un événement webhook entrant.

Les identifiants (clé/secret Monetbil, client ID/secret PayPal) vivent uniquement dans `.env`, jamais commités — même règle que le reste du projet.

**Devises** : les dons en Mobile Money sont toujours en XAF (devise déjà par défaut sur `Donation.currency`). Les dons PayPal sont enregistrés en EUR (PayPal ne supporte pas le XAF) — le formulaire n'affiche donc les montants suggérés en XAF que pour le canal Mobile Money ; le canal PayPal affiche ses propres montants suggérés en EUR (10 / 20 / 50 € + montant libre, minimum 1 €).

## Modèle de données

**`DonationPledge`** (nouveau modèle) — l'engagement de don récurrent :
- `donor_name`, `donor_email`, `donor_phone`
- `amount`, `currency`
- `channel` (`mobile_money` | `paypal`)
- `project_id` (nullable, `belongsTo Project`)
- `status` (`active` | `cancelled`)
- `paypal_subscription_id` (nullable — rempli uniquement pour le canal PayPal)
- `next_reminder_at` (nullable — rempli uniquement pour le canal `mobile_money`, avance d'un mois après chaque rappel envoyé)

**`Donation`** (existant, modifié) — chaque paiement individuel, ponctuel ou issu d'un engagement :
- Ajout d'une colonne `donation_pledge_id` (nullable, `belongsTo DonationPledge`) — `null` pour un don ponctuel classique.
- Aucun autre changement de schéma ; `reference`, `amount`, `currency`, `channel`, `status`, `project_id`, `paid_at`, `payload` restent tels quels.

## Parcours et routes

| Route | Rôle |
|---|---|
| `GET /faire-un-don` | Formulaire public : projet (optionnel, sinon don général), montant (paliers suggérés 1 000 / 5 000 / 10 000 / 25 000 XAF + montant libre, minimum 500 XAF), fréquence (ponctuel / mensuel), canal (Mobile Money / PayPal), coordonnées du donateur |
| `POST /faire-un-don` | Crée le `Donation` (`status=pending`) et, si récurrent, le `DonationPledge` associé ; redirige vers l'URL du widget Monetbil ou l'URL d'approbation PayPal |
| `GET /dons/retour` | Page d'atterrissage après retour du prestataire (« paiement en cours de confirmation, vous recevrez un email ») — n'affirme jamais un succès : la seule source de vérité est le webhook |
| `POST /webhooks/monetbil` | Notification Monetbil — hors CSRF, signature vérifiée + `checkPayment` obligatoire avant toute mise à jour |
| `POST /webhooks/paypal` | Notification PayPal — hors CSRF, événement vérifié via l'API PayPal avant tout traitement |
| Commande Artisan planifiée (quotidienne) | Sélectionne les `DonationPledge` actifs du canal `mobile_money` dont `next_reminder_at <= aujourd'hui`, crée un nouveau `Donation` pending + génère un nouveau lien Monetbil, envoie l'email de rappel, avance `next_reminder_at` d'un mois calendaire (`Carbon::addMonthNoOverflow()`, pour que le 31 janvier avance proprement au 28/29 février plutôt que de déborder sur mars) |

Un webhook confirmant un paiement réussi (`Donation.status = successful`) déclenche l'envoi d'un email de remerciement avec reçu PDF en pièce jointe (génération via `barryvdh/laravel-dompdf`, à ajouter en dépendance).

## Idempotence

Les webhooks peuvent être reçus plusieurs fois pour un même paiement (retries réseau côté prestataire). Toute mise à jour de `Donation` doit être idempotente : si le statut est déjà `successful`, un nouveau webhook confirmant le même paiement ne doit ni renvoyer un second email de remerciement, ni dupliquer un traitement — vérifier l'état actuel avant d'agir, pas seulement écrire le nouveau statut.

## Administration (Filament)

Nouvelle resource `DonationPledge` : lecture (liste des engagements actifs/annulés, montant, canal, donateur, projet) + une action permettant à un admin d'annuler manuellement un engagement (passe `status` à `cancelled`, arrête les rappels/abonnement). Pas de création manuelle (même logique que `Donation` : la vérité vient du parcours de don public, pas d'une saisie admin). La resource `Donation` existante n'est pas modifiée.

## Tests

Les webhooks ne peuvent pas appeler les vrais serveurs Monetbil/PayPal en test : `Http::fake()` simule leurs réponses (vérification de signature, `checkPayment`, vérification d'événement PayPal), afin d'exercer réellement toute la logique métier applicative (mise à jour de statut, envoi d'email, idempotence sur webhook dupliqué) sans dépendre de services externes réels. Chaque route/webhook a un test de bout en bout asserting un comportement réel (base de données, email en file, contenu de page), pas des mocks de la logique métier elle-même.

## Hors périmètre (phases suivantes)

- Formulaire de candidature bénévole réel (`/devenir-benevole` reste une page d'attente) — Phase 4.
- Espace membre, parrainage actif, newsletter double opt-in — Phase 4.
- i18n, SEO avancé, accessibilité, RGPD (y compris la conservation/anonymisation des données de don) — Phase 5.
