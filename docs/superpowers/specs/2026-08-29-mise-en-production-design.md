# Mise en production — Design

**Phase 7, volet "mise en production".** Déployer l'application Laravel 12 / Filament 4 sur le domaine réel `exister-org.com`, en remplacement du vieux site PHP procédural actuellement en ligne sur ce même hébergement, avec les vraies données opérationnelles (déjà seedées, cf. commit `066dd0f`) et les vraies clés de paiement CamPay/PayPal en production.

## Contexte et contraintes découvertes

L'hébergement (`camoo.hosting`, compte cPanel `existe5396`) impose plusieurs contraintes non négociables, découvertes en investiguant avant ce design :

- **PHP** : le compte a PHP 8.2.30 disponible (confirmé via `composer -V` et `artisan` dans le Terminal cPanel), ce qui satisfait `^8.2` requis par Laravel 12. Attention : un sous-compte SSH séparé (`sshexiste5396_ad`, utilisé pour la migration de données réelles) n'expose que PHP 8.1 en CLI — il ne doit **pas** servir à l'exécution de l'app, seulement au transfert de fichiers (SFTP).
- **Console d'exécution** : le compte principal `existe5396` n'a **pas d'accès SSH direct** — uniquement un Terminal web cPanel filtré par un wrapper de sécurité ("CSHIELD") qui n'autorise qu'un jeu de commandes précis : `artisan`, `composer`, `git`, navigation/fichiers basiques (`cd`, `ls`, `cp`, `mv`, `tar`, etc.). Les commandes interactives ou de longue durée (`tinker`, `serve`, workers en arrière-plan) sont bloquées. Ce Terminal ne peut être piloté que manuellement, par l'utilisateur qui colle les commandes et renvoie la sortie — l'agent ne peut pas s'y connecter directement.
- **Racine du projet fixe** : le Terminal cPanel est verrouillé sur `/home/existe5396/public_html` comme unique racine navigable ("cd dans le projet uniquement") — impossible de faire vivre l'app Laravel en dehors de ce dossier et de la faire piloter par ce Terminal.
- **Contenu actuel de `public_html`** : le vieux site PHP procédural (94 fichiers : `index.php`, `connect.php`, `benevol.php`, etc. — le même corpus audité en Phase 7/volet révocation des identifiants) sert actuellement `exister-org.com` en production réelle.
- **Node.js** : pas nécessaire côté serveur — les assets Vite sont compilés localement (`npm run build`) avant l'envoi.

## Disposition des fichiers sur le serveur

Puisque le Terminal cPanel est verrouillé sur `public_html` comme racine unique et qu'aucun accès aux symlinks/vhost n'est disponible pour faire vivre l'app hors du web root, l'app Laravel est déployée **entièrement dans `public_html`**, avec le contenu du dossier `public/` de Laravel remonté à la racine :

- `public_html/index.php` (ex-`public/index.php`, chemins `vendor/`, `bootstrap/app.php` corrigés pour ne plus remonter d'un niveau)
- `public_html/build/` (assets Vite compilés)
- `public_html/app/`, `public_html/vendor/`, `public_html/bootstrap/`, `public_html/config/`, etc. (reste de l'app Laravel)
- Un `.htaccess` à la racine de `public_html` bloque l'accès web direct à tout ce qui n'est pas censé être public (`app/`, `.env`, `storage/`, `bootstrap/`, `config/`, `database/`, `resources/`, `routes/`, `vendor/`, `tests/` s'il est présent).

## Processus de déploiement

1. **Sauvegarde de l'existant** (première étape, non négociable) :
   `tar czf ~/backup-ancien-site-$(date +%Y%m%d).tar.gz public_html/`
   — l'archive part dans le home du compte, hors de `public_html`, donc jamais écrasée par la suite.
2. **Vidage de `public_html`** (l'ancien site part, déjà sauvegardé).
3. **Envoi du code** par SFTP (compte `sshexiste5396_ad`, déjà utilisé pour la migration de données) : tout le dépôt Laravel sauf `vendor/`, `node_modules/`, `.git`, `tests/`, `docs/`, `.claude/`. Les assets Vite (`public/build/`) sont compilés localement avant l'envoi.
4. **Dépendances PHP** : `composer install --no-dev --optimize-autoloader`, exécuté dans le Terminal cPanel (composer 2.9.5 confirmé disponible).
5. **Aplatissement** : le contenu de `public/` remonte à la racine de `public_html` (voir section précédente), `index.php` corrigé, `.htaccess` ajouté.
6. **Lien de stockage public** : `artisan storage:link` — nécessaire pour que les médias réels seedés (logos, photos d'équipe, visuels de projets, cf. commit `066dd0f`) soient servables publiquement.
7. **Configuration et données** : `artisan key:generate`, `artisan migrate --force`, `artisan db:seed --force`.
8. **Cache production** : `artisan config:cache`, `artisan route:cache`, `artisan view:cache`.

Chaque étape sensible est communiquée comme commande exacte à copier-coller dans le Terminal cPanel ; l'utilisateur renvoie la sortie avant de passer à l'étape suivante.

## Configuration `.env` production

- **`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://exister-org.com`** — le HTTPS existant (AutoSSL cPanel) doit continuer de fonctionner sans changement de configuration DNS/certificat.
- **Base de données** : nouvelle base MySQL dédiée (ex. `existe5396_exister_v2`), créée via l'interface cPanel "MySQL Databases", distincte de l'ancienne `existe5396_exister`. Raison : l'ancienne base contient les vraies données de dons/bénévoles/prospects volontairement exclues de la migration (RGPD, cf. `phase7-migration-donnees-reelles`), et son schéma procédural ne peut de toute façon pas cohabiter avec les migrations Laravel. L'utilisateur crée l'utilisateur/mot de passe MySQL dans cPanel et les transmet au moment de composer le `.env`.
- **Email transactionnel** : SMTP inclus dans le compte cPanel (`mail.exister-org.com`) comme choix de départ — gratuit, suffisant pour le volume d'une NGO. Migration vers un service tiers (Mailgun/Postmark) possible plus tard si la délivrabilité pose problème, hors scope de ce volet.
- **Clés de paiement réelles** (`CAMPAY_USERNAME`, `CAMPAY_PASSWORD`, `PAYPAL_CLIENT_ID`, `PAYPAL_CLIENT_SECRET`, `PAYPAL_WEBHOOK_ID`) et **`ADMIN_SEED_PASSWORD`** : déjà disponibles côté utilisateur (comptes marchands CamPay et PayPal Business actifs, clés production — pas sandbox). Transmises une à une au moment de composer le `.env` de production, intégrées directement dans le fichier envoyé au serveur, jamais réaffichées dans le chat après coup ni committées dans le dépôt git.
- **Queue** : `QUEUE_CONNECTION=sync` en production (au lieu de `database`) — les jobs (emails de confirmation, notifications) s'exécutent en ligne dans la requête plutôt que via un worker en arrière-plan. Le Terminal cPanel bloque les process persistants (pas de `queue:work` possible), et le volume d'une NGO ne justifie pas la complexité d'un vrai worker. Léger surcoût de latence sur les webhooks de paiement, jugé acceptable.

## Tâche planifiée (hors scope immédiat)

`SendCamPayReminderEmails` (relance des dons CamPay en attente) nécessite un vrai cron système (`artisan schedule:run` chaque minute) via la fonctionnalité cPanel "Cron Jobs" — indépendante du Terminal CSHIELD. Non bloquant pour le lancement : c'est un rappel automatique, pas un flux critique. À configurer dans un passage ultérieur, une fois le site en ligne et stable.

## Plan de retour arrière

Si un problème grave survient après bascule, restauration de `backup-ancien-site-*.tar.gz` (étape 1) dans `public_html`. C'est pourquoi la sauvegarde est la toute première étape du déploiement, avant toute suppression.

## Hors scope

- Migration vers un serveur/VPS dédié (écarté : PHP 8.2 confirmé disponible sur l'hébergement actuel, donc pas nécessaire pour ce lancement).
- Mise en place d'un vrai worker de queue (`queue:work` persistant) — `sync` suffit au volume actuel ; à reconsidérer si le trafic augmente significativement.
- Service d'email tiers (Mailgun/Postmark) — SMTP cPanel suffisant au démarrage.
- Configuration du cron `schedule:run` pour les relances CamPay — traité séparément après la mise en ligne.
