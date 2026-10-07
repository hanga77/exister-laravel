# Phase 3 — Paiements réels pour les dons — Design

## Objectif

Remplacer les pages d'attente `/faire-un-don` (« bientôt disponible ») construites en Phase 2 par un vrai parcours de don, avec paiement réel via deux prestataires :
- **CamPay** (mobile money, XAF) — prestataire réellement utilisé par l'association (confirmé : le bouton « Payer » de l'ancien site appelait `dons.php`, qui redirigeait vers un lien `campay.net` généré côté CamPay ; le dossier SDK Monetbil présent dans l'ancien dépôt était chargé sur la page mais jamais réellement invoqué par aucun bouton — mort).
- **PayPal** (carte/PayPal) — déjà utilisé aussi sur l'ancien site (bouton « PayPal Donate » basique, non relié à la base de données) ; Phase 3 l'intègre proprement côté serveur pour que chaque don PayPal soit enregistré comme les autres.

Séquencement : CamPay est implémenté et fonctionnel en premier ; PayPal est ajouté ensuite dans la même phase, sur la même architecture.

`/devenir-benevole` reste une page d'attente — le vrai formulaire de candidature bénévole est prévu en Phase 4, hors périmètre ici.

## Contrat API CamPay (vérifié depuis le SDK officiel `CamPay/campay-python-sdk`)

- **Base URL** : `https://demo.campay.net` (bac à sable) / `https://www.campay.net` (production).
- **Authentification** : `POST /api/token/` avec `{"username": "...", "password": "..."}` → réponse `{"token": "..."}`. Toutes les autres requêtes envoient l'en-tête `Authorization: Token <jeton>`. Le jeton est redemandé à chaque appel serveur (pas de cache) — volumes de dons d'une petite ONG, la simplicité prime sur l'optimisation.
- **Génération du lien de paiement** : `POST /api/get_payment_link/` avec `{amount, currency, description, external_reference, redirect_url, failure_redirect_url, from, first_name, last_name, email, payment_options}` → réponse `{"link": "...", "reference": "..."}`. `link` est une vraie page CamPay hébergée où le donateur choisit son opérateur mobile money ; `reference` sert à la vérification ultérieure.
- **Vérification du statut** : `GET /api/transaction/{reference}/` (en-tête `Authorization: Token <jeton>`) → réponse incluant `status` (`PENDING` | `SUCCESSFUL` | `FAILED`).
- **Pas de mécanisme de signature de webhook documenté** dans le SDK officiel. Conséquence directe sur la conception de sécurité ci-dessous.

## Décision de sécurité fondatrice

L'ancien code faisait confiance à un lien de paiement statique sans jamais revérifier quoi que ce soit côté serveur — n'importe qui connaissant l'URL pouvait la visiter sans avoir payé. Phase 3 corrige structurellement ce défaut, et va plus loin que la seule vérification de signature :

- **CamPay** : le webhook entrant n'est **jamais** une source de vérité, signé ou non — il ne sert qu'à déclencher une revérification. À réception d'un webhook (ou par une commande planifiée de rattrapage, cf. plus bas), le serveur appelle systématiquement `GET /api/transaction/{reference}/` **avec son propre jeton** pour obtenir le statut réel avant de modifier un `Donation`. Comme la référence est vérifiée contre l'API CamPay avec nos propres identifiants (jamais ceux du webhook), un attaquant ne peut pas falsifier un don réussi en POSTant simplement des données arbitraires sur l'endpoint webhook — cette conception est robuste même en l'absence de signature documentée.
- **PayPal** : vérifier chaque événement webhook via l'API de vérification de signature de PayPal (`/v1/notifications/verify-webhook-signature`) avant de le traiter — PayPal documente et fournit ce mécanisme, donc on l'utilise.

**Filet de sécurité supplémentaire pour CamPay (webhook non signé)** : une commande Artisan planifiée (toutes les 15 minutes) reparcourt les `Donation` en statut `pending` du canal `mobile_money` de plus de 2 minutes et appelle `GET /api/transaction/{reference}/` pour chacune — au cas où le webhook n'arrive jamais (réseau, panne CamPay). Cela garantit qu'aucun don ne reste bloqué indéfiniment en attente même sans webhook fiable.

## Architecture

Intégration HTTP directe via le client `Http` de Laravel, sans SDK tiers lourd — cohérent avec le style déjà établi dans le projet (ex. `App\Support\OrganizationStats`). Deux classes de service :
- `App\Services\Payments\CamPayGateway` : obtient un jeton, génère un lien de paiement (`get_payment_link`), et vérifie le statut réel d'une transaction (`get_transaction_status`).
- `App\Services\Payments\PayPalGateway` : obtient un jeton OAuth2 (client credentials), crée une commande (Orders API v2) ou un abonnement (Subscriptions API v1), et vérifie la signature d'un événement webhook entrant.

Les identifiants (username/password CamPay, client ID/secret PayPal) vivent uniquement dans `.env`, jamais commités — même règle que le reste du projet.

**Devises** : les dons CamPay sont toujours en XAF (devise déjà par défaut sur `Donation.currency`). Les dons PayPal sont enregistrés en EUR (PayPal ne supporte pas le XAF) — le formulaire n'affiche donc les montants suggérés en XAF que pour le canal Mobile Money ; le canal PayPal affiche ses propres montants suggérés en EUR (10 / 20 / 50 € + montant libre, minimum 1 €).

## Contrainte technique actée : recevabilité récurrente

CamPay n'expose pas d'API de prélèvement récurrent (confirmé : le SDK n'a que `collect`/`get_payment_link`, aucune notion d'abonnement) — chaque paiement mobile money exige une validation manuelle du donateur sur son téléphone ou sur la page CamPay. Un don « récurrent » via CamPay se traduit donc par : un `DonationPledge` (engagement) créé une fois, puis un **rappel mensuel par email** contenant un nouveau lien de paiement CamPay que le donateur doit valider chaque mois. PayPal, lui, gère un vrai abonnement auto-renouvelé (API Subscriptions) : une fois approuvé, les prélèvements suivants sont automatiques et notifiés par webhook, sans action du donateur.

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
- Ajout d'une colonne `provider_reference` (nullable, string) — la `reference` renvoyée par CamPay ou l'ID de transaction PayPal, distincte de `reference` (notre propre référence interne `EXI-...` déjà générée par l'application), nécessaire pour appeler `GET /api/transaction/{reference}/` ou l'équivalent PayPal.
- Aucun autre changement de schéma ; `reference`, `amount`, `currency`, `channel`, `status`, `project_id`, `paid_at`, `payload` restent tels quels.

## Parcours et routes

| Route | Rôle |
|---|---|
| `GET /faire-un-don` | Formulaire public : projet (optionnel, sinon don général), montant (paliers suggérés 1 000 / 5 000 / 10 000 / 25 000 XAF + montant libre, minimum 500 XAF pour Mobile Money ; 10 / 20 / 50 € + libre, minimum 1 € pour PayPal), fréquence (ponctuel / mensuel), canal (Mobile Money / PayPal), coordonnées du donateur |
| `POST /faire-un-don` | Crée le `Donation` (`status=pending`) et, si récurrent, le `DonationPledge` associé ; redirige vers le lien de paiement CamPay ou l'URL d'approbation PayPal |
| `GET /dons/retour` | Page d'atterrissage après retour du prestataire (« paiement en cours de confirmation, vous recevrez un email ») — n'affirme jamais un succès : la seule source de vérité est la vérification serveur |
| `POST /webhooks/campay` | Notification CamPay — hors CSRF ; ne fait que déclencher `GET /api/transaction/{reference}/` avant toute mise à jour, ne fait jamais confiance au contenu du webhook lui-même |
| `POST /webhooks/paypal` | Notification PayPal — hors CSRF, événement vérifié via l'API PayPal avant tout traitement |
| Commande Artisan planifiée (toutes les 15 min) | Filet de sécurité : revérifie les `Donation` `pending` (canal `mobile_money`, âgées de plus de 2 min) directement auprès de CamPay, au cas où le webhook n'arrive jamais |
| Commande Artisan planifiée (quotidienne) | Sélectionne les `DonationPledge` actifs du canal `mobile_money` dont `next_reminder_at <= aujourd'hui`, crée un nouveau `Donation` pending + génère un nouveau lien CamPay, envoie l'email de rappel, avance `next_reminder_at` d'un mois calendaire (`Carbon::addMonthNoOverflow()`, pour que le 31 janvier avance proprement au 28/29 février plutôt que de déborder sur mars) |

Un don confirmé (`Donation.status = successful`, qu'il vienne du webhook ou du filet de sécurité) déclenche l'envoi d'un email de remerciement avec reçu PDF en pièce jointe (génération via `barryvdh/laravel-dompdf`, à ajouter en dépendance).

## Idempotence

Les webhooks peuvent être reçus plusieurs fois pour un même paiement, et le filet de sécurité planifié peut re-vérifier une transaction déjà confirmée. Toute mise à jour de `Donation` doit être idempotente : si le statut est déjà `successful`, une nouvelle confirmation (webhook ou filet de sécurité) ne doit ni renvoyer un second email de remerciement, ni dupliquer un traitement — vérifier l'état actuel avant d'agir, pas seulement écrire le nouveau statut.

## Administration (Filament)

Nouvelle resource `DonationPledge` : lecture (liste des engagements actifs/annulés, montant, canal, donateur, projet) + une action permettant à un admin d'annuler manuellement un engagement (passe `status` à `cancelled`, arrête les rappels/abonnement). Pas de création manuelle (même logique que `Donation` : la vérité vient du parcours de don public, pas d'une saisie admin). La resource `Donation` existante n'est pas modifiée.

## Tests

Les webhooks et vérifications ne peuvent pas appeler les vrais serveurs CamPay/PayPal en test : `Http::fake()` simule leurs réponses (jeton, `get_payment_link`, `get_transaction_status`, vérification d'événement PayPal), afin d'exercer réellement toute la logique métier applicative (mise à jour de statut, envoi d'email, idempotence sur webhook/filet de sécurité dupliqué) sans dépendre de services externes réels. Chaque route/webhook/commande planifiée a un test de bout en bout asserting un comportement réel (base de données, email en file, contenu de page), pas des mocks de la logique métier elle-même.

## Hors périmètre (phases suivantes)

- Formulaire de candidature bénévole réel (`/devenir-benevole` reste une page d'attente) — Phase 4.
- Espace membre, parrainage actif, newsletter double opt-in — Phase 4.
- i18n, SEO avancé, accessibilité, RGPD (y compris la conservation/anonymisation des données de don) — Phase 5.
