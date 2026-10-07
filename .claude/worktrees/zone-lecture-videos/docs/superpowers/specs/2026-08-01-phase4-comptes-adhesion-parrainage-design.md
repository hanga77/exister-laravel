# Phase 4 — Comptes publics, adhésion et parrainage actif — Design

## Objectif et périmètre

Le site n'a aujourd'hui aucun compte public : seul le panel admin Filament existe, réservé aux rôles Admin/Éditeur. Phase 4 introduit de vrais comptes publics et construit par-dessus l'adhésion payante et le parrainage actif :

- **Comptes publics** : inscription (nom, email, mot de passe, téléphone optionnel, code de parrainage optionnel), vérification d'email obligatoire avant connexion, connexion, mot de passe oublié.
- **Adhésion** : cotisation à montant libre (avec minimum), durée fixe d'un an, payée via CamPay ou PayPal — réutilise les passerelles construites en Phase 3.
- **Parrainage actif** : code de parrainage visible dans l'espace membre + liste des filleuls inscrits + crédit automatique de 1 000 XAF par filleul dès sa première cotisation payée, sans plafond, déduit de la prochaine cotisation du parrain (report du surplus si le crédit dépasse le montant dû).
- **Espace membre** : statut d'adhésion + bouton payer/renouveler, code de parrainage + filleuls + solde de crédit, historique des dons personnels, modification du profil.

**Hors périmètre (Phase 5)** : formulaire de candidature bénévole réel (`/devenir-benevole` reste une page d'attente), newsletter double opt-in — ni l'un ni l'autre n'a besoin de comptes publics, donc reportés à une phase plus légère et indépendante.

## Charte graphique

Les nouvelles pages publiques (inscription, connexion, mot de passe oublié, espace membre) suivent exactement `docs/charte-graphique.md` — bleu primaire `#4064c2`, bleu nuit `#032e42`, police Epilogue, logos existants dans `public/images/brand/` — la même charte déjà appliquée à toutes les pages publiques construites en Phases 2 et 3. Aucune nouvelle extraction de style n'est nécessaire ; les vues générées par Breeze sont restylées pour s'y conformer plutôt que de garder l'apparence par défaut de Breeze.

## Approche technique — comptes publics

Le site public est en Blade + Tailwind v4 (pas de Livewire/Inertia côté public). **Laravel Breeze, stack Blade**, est utilisé pour scaffolder inscription/connexion/mot de passe oublié/vérification email : vues Blade éditables et contrôleurs standards, qu'on restyle ensuite pour coller à la charte graphique existante (#4064c2, Epilogue). On supprime ce qui ne sert pas du scaffolding par défaut (pas de Livewire/Inertia, pas de page de profil Breeze si redondante avec la page profil de l'espace membre).

Alternatives écartées : Fortify (headless — obligerait à écrire nous-mêmes toutes les vues pour un résultat équivalent à Breeze ici, sans bénéfice) ; authentification 100% custom (réimplémenter hash de mot de passe/tokens de réinitialisation/vérification email à la main — plus risqué et plus long sans raison de ne pas utiliser les mécanismes déjà fournis par Laravel).

Le guard `web` déjà utilisé implicitement par Filament reste le même — un membre connecté ne peut pas accéder au panel admin puisque `User::canAccessPanel()` vérifie déjà explicitement le rôle Admin/Éditeur (`app/Models/User.php`, inchangé).

`/mon-compte` et le paiement d'adhésion exigent les middlewares `auth` + `verified` ; la navigation publique existante (dons, actualités, projets, etc.) reste inchangée, sans connexion requise.

## Modèle de données

**`users`** (existant, modifié) — aucune nouvelle colonne nécessaire : `referral_code` et `referred_by` existent déjà depuis la Phase 1. Le champ `phone` existant est réutilisé pour le téléphone optionnel à l'inscription.

**`memberships`** (existant, modifié) — ajout de deux colonnes miroir de `donations` :
- `channel` (string, `mobile_money` | `paypal`) — nullable tant que non payé.
- `provider_reference` (string, nullable) — la référence CamPay ou l'ID de commande PayPal, nécessaire pour la revérification serveur.

Le reste (`amount`, `currency`, `status`, `started_at`, `expires_at`, `user_id`) reste inchangé. `status` utilise l'enum `MembershipStatus` existant (`Pending`/`Active`/`Expired`).

**`referral_credits`** (nouveau modèle) — registre auditable des crédits de parrainage, pas un simple compteur :
- `referrer_id` (`belongsTo User`) — le parrain qui reçoit le crédit.
- `referred_user_id` (`belongsTo User`) — le filleul dont la première cotisation a déclenché le crédit.
- `amount` (decimal 12,2) — toujours 1 000.00 XAF pour l'instant, mais stocké explicitement plutôt que codé en dur, pour permettre un barème différent plus tard sans migration.
- `status` (`available` | `consumed`).
- `membership_id` (`belongsTo Membership`, nullable) — rempli au moment de la consommation, indique quelle cotisation du parrain a été couverte par ce crédit.
- Timestamps.

## Cycle de vie d'une adhésion

Chaque paiement de cotisation crée une **nouvelle** ligne `Membership` — comme pour les `Donation`, une ligne par événement de paiement, jamais de mise à jour d'une ligne existante pour un renouvellement. « Première adhésion active pour cet utilisateur » (déclencheur du crédit de parrainage) se détermine en vérifiant si l'utilisateur a déjà une autre `Membership` au statut `Active` ou passée par `Active`, toutes lignes confondues, avant celle-ci.

Date de début du renouvellement : si l'utilisateur a une `Membership` encore `Active` (pas encore expirée) au moment du renouvellement, la nouvelle période démarre à l'`expires_at` de l'adhésion en cours (le membre ne perd pas les jours déjà payés) plutôt qu'à la date du jour. Si aucune adhésion active n'existe (jamais adhéré, ou adhésion expirée), la nouvelle période démarre à la date du jour.

## Flux d'inscription et de parrainage

1. Le visiteur remplit le formulaire d'inscription. S'il saisit un code de parrainage, le système cherche un `User` avec ce `referral_code` :
   - Trouvé → `referred_by` est renseigné avec l'id de ce `User`.
   - Non trouvé → le champ est simplement ignoré (pas d'erreur affichée) ; un visiteur ne doit jamais être bloqué à l'inscription à cause d'un code mal recopié.
2. Un email de vérification est envoyé (mécanisme Laravel standard `MustVerifyEmail`). Le compte existe mais ne peut pas se connecter à `/mon-compte` tant que l'email n'est pas vérifié (`verified` middleware).
3. Une fois vérifié, le membre peut se connecter et payer une adhésion.
4. **Création du crédit de parrainage** : quand une `Membership` passe à `Active` pour la toute première fois pour un utilisateur donné (pas à chaque renouvellement), et que cet utilisateur a un `referred_by` non nul, une ligne `ReferralCredit` de 1 000 XAF est créée pour le parrain, statut `available`. Cette logique vit dans l'action de confirmation de paiement (voir plus bas), après la mise à jour du statut de la `Membership`.
5. **Consommation du crédit** : au moment où un membre initie le paiement de sa propre cotisation, le contrôleur additionne ses `ReferralCredit` `available` (toujours des multiples de 1 000). Les plus anciens sont consommés en premier, jamais de crédit partiel :
   - Le total des crédits consommés est plafonné au montant dû (on ne consomme jamais plus de crédits que nécessaire pour couvrir la cotisation).
   - Si crédits disponibles ≥ montant dû : les crédits nécessaires sont marqués `consumed` + `membership_id`, **aucun appel CamPay/PayPal n'est effectué**, la `Membership` passe directement à `Active`. Le surplus de crédit (par tranches de 1 000) reste `available` pour la prochaine cotisation.
   - Si crédits disponibles < montant dû (ou aucun) : les crédits disponibles sont consommés pour couvrir une partie, et seule la différence restante est envoyée à CamPay/PayPal comme montant à payer.

## Parcours et routes

| Route | Rôle |
|---|---|
| `GET /inscription`, `POST /inscription` | Formulaire d'inscription (Breeze, personnalisé pour le champ code de parrainage optionnel) |
| `GET /connexion`, `POST /connexion` | Connexion (Breeze) |
| `GET /mot-de-passe-oublie`, `POST /mot-de-passe-oublie`, `GET /reinitialiser-mot-de-passe/{token}`, `POST /reinitialiser-mot-de-passe` | Flux standard Breeze de réinitialisation |
| `GET /verification-email` | Page d'attente + bouton renvoyer le lien (Breeze) |
| `POST /deconnexion` | Déconnexion |
| `GET /mon-compte` | Espace membre (voir ci-dessous) — `auth` + `verified` |
| `GET /mon-compte/adhesion/payer` | Formulaire de paiement de cotisation (montant libre + canal) — `auth` + `verified` |
| `POST /mon-compte/adhesion/payer` | Crée une nouvelle `Membership` `pending` (dates calculées selon le cycle de vie ci-dessus), applique les crédits disponibles, redirige vers CamPay/PayPal si un reliquat reste dû, ou confirme immédiatement si le crédit couvre tout |
| `PATCH /mon-compte/profil` | Mise à jour nom/email/téléphone/mot de passe — `auth` + `verified` |

Webhooks existants (`POST /webhooks/campay`, `POST /webhooks/paypal`) **généralisés** : ils cherchent la référence reçue d'abord dans `donations`, puis dans `memberships`, et délèguent à l'action de confirmation appropriée. Le filet de sécurité planifié (15 minutes, Phase 3) est étendu pour revérifier aussi les `Membership` `pending` de plus de 2 minutes, pas seulement les `Donation`.

## Idempotence et sécurité des paiements

`App\Actions\ConfirmDonation` (Phase 3) devient `App\Actions\ConfirmPayment`, généralisée pour accepter soit une `Donation` soit une `Membership` :
- Même garde d'idempotence qu'avant : un paiement déjà `Successful`/`Active` n'est jamais retraité (pas de second email, pas de nouvelle création de crédit de parrainage).
- Même principe de sécurité qu'en Phase 3 : le webhook n'est jamais une source de vérité pour son propre statut — CamPay est revérifié via `GET /api/transaction/{reference}/` avec les identifiants propres de l'application, PayPal est vérifié via sa signature avant tout accès BDD.
- Pour une `Membership`, la confirmation réussie déclenche, dans l'ordre : passage du statut à `Active` (les dates `started_at`/`expires_at` sont déjà calculées à la création de la ligne, voir « Cycle de vie d'une adhésion »), création du crédit de parrainage si applicable (première adhésion active + parrain existant), envoi de l'email de confirmation d'adhésion.

## Espace membre (`/mon-compte`)

Quatre blocs sur une seule page :

1. **Adhésion** : statut (`Actif` jusqu'à telle date / `Expiré` / jamais adhéré), bouton « Payer/renouveler mon adhésion » menant vers `/mon-compte/adhesion/payer`.
2. **Parrainage** : code à copier/partager, liste des filleuls inscrits (nom, date d'inscription, statut d'adhésion), solde de crédit disponible (somme des `ReferralCredit` `available` du membre).
3. **Historique de dons** : liste des `Donation` où `donor_email` correspond à l'email du compte connecté — lien best-effort par email, pas par `user_id` (`Donation` n'a pas de colonne `user_id` et beaucoup de dons resteront faits sans compte, en donateur anonyme). Un futur don fait en étant connecté peut pré-remplir nom/email (confort), mais reste un don classique sans lien fort vers le compte dans cette phase.
4. **Profil** : nom, email, téléphone, changement de mot de passe.

## Administration (Filament)

- **`MembershipResource`** (nouvelle) : lecture des adhésions (montant, devise, canal, statut, dates, membre lié, crédits consommés) ; `canCreate(): false` — même logique que `DonationResource`/`DonationPledgeResource`, la vérité vient du parcours de paiement public.
- **`ReferralCreditResource`** (nouvelle) : lecture seule des crédits de parrainage (parrain, filleul, montant, statut, adhésion associée si consommé) — permet à l'équipe de répondre à une question d'un membre sur son solde sans requête directe en base.
- **`UserResource`** (existante, modifiée) : ajout d'une colonne « Statut adhésion » dans la liste des comptes, dérivée de la dernière `Membership` du membre.

`DonationResource` reste inchangée.

## Sécurité

- Mots de passe hashés via le mécanisme Laravel standard déjà utilisé pour les comptes admin (bcrypt, `'password' => 'hashed'` cast déjà présent sur `User`).
- Limitation de débit (`throttle`) sur connexion et inscription — nouvelle surface d'attaque (brute force, credential stuffing) qui n'existait pas avant cette phase, gérée par le middleware `throttle` standard de Breeze.
- Argent : même discipline que les Phases 1-3 — jamais de float en dehors d'un affichage `number_format()`, sommes de crédits via `bcadd` si des totaux doivent être calculés côté serveur.
- CSRF : les nouvelles routes d'authentification et de paiement d'adhésion restent protégées normalement (pas d'exception CSRF nécessaire, contrairement aux webhooks).

## Tests

- Flux d'authentification (inscription avec/sans code de parrainage valide/invalide, vérification email, connexion, mot de passe oublié) avec les helpers de test standards de Laravel/Breeze.
- `Http::fake()` pour les appels CamPay/PayPal lors du paiement d'adhésion, comme en Phase 3 — jamais d'appel réel en test.
- Assertions BDD réelles pour la création et la consommation des crédits de parrainage (pas de mock de la logique métier) : première adhésion active crée bien un crédit pour le parrain ; un renouvellement ne crée pas de second crédit ; la consommation respecte l'ordre FIFO et ne dépasse jamais le montant dû ; le surplus de crédit est bien reporté.
- Test de bout en bout du webhook généralisé : une référence de `Donation` route vers `ConfirmPayment` avec une `Donation`, une référence de `Membership` route vers `ConfirmPayment` avec une `Membership`, une référence inconnue renvoie 404.

## Hors périmètre (phases suivantes)

- Formulaire de candidature bénévole réel (`/devenir-benevole` reste une page d'attente) — Phase 5.
- Newsletter double opt-in — Phase 5.
- Lien fort `user_id` sur `Donation` (don fait en étant connecté rattaché explicitement au compte) — pourrait être ajouté en Phase 5 ou plus tard si le lien par email s'avère insuffisant.
- i18n, SEO avancé, accessibilité, RGPD (conservation/anonymisation des données de compte et de don) — Phase 6 (renumérotée depuis l'ancienne Phase 5).
- Migration des données, mise en production, révocation des identifiants exposés dans l'ancien dépôt public — Phase 7 (renumérotée depuis l'ancienne Phase 6).
