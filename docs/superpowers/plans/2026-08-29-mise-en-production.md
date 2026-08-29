# Mise en production Exister Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task (subagent-driven-development does not fit — most tasks require a human relaying commands through a web Terminal the agent cannot reach). Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Déployer l'application Laravel 12 / Filament 4 sur `exister-org.com` (hébergement `camoo.hosting`, compte cPanel `existe5396`), en remplacement du vieux site PHP procédural actuellement en ligne, avec les vraies données seedées (commit `066dd0f`) et les vraies clés de paiement CamPay/PayPal en production.

**Architecture:** L'app Laravel entière est déployée directement dans `public_html` (contenu de `public/` remonté à la racine), car le Terminal cPanel disponible est verrouillé sur ce dossier comme unique racine navigable et n'offre aucun accès SSH direct à l'agent. Chaque tâche est marquée **[AGENT]** (l'agent l'exécute lui-même — build local, SFTP) ou **[HUMAIN]** (l'agent donne la commande exacte, l'utilisateur l'exécute dans le Terminal cPanel et colle la sortie).

**Tech Stack:** Laravel 12, PHP 8.2, Composer 2.9.5 (côté serveur), Vite (build local), SFTP (sous-compte `sshexiste5396_ad`), Terminal cPanel filtré "CSHIELD" (côté serveur, `artisan`/`composer`/fichiers seulement).

**Spec:** `docs/superpowers/specs/2026-08-29-mise-en-production-design.md`

## Global Constraints

- PHP serveur : 8.2.30 confirmé (`composer -V` exécuté dans le Terminal cPanel) — jamais utiliser le sous-compte SSH `sshexiste5396_ad` pour exécuter du PHP (il n'expose que PHP 8.1, insuffisant pour Laravel 12 `^8.2`), seulement pour le transfert de fichiers.
- Aucun accès SSH direct de l'agent au compte principal `existe5396` — toute commande serveur passe par relai humain via le Terminal cPanel.
- Racine serveur fixe : `/home/existe5396/public_html`. L'app Laravel y est aplatie (contenu de `public/` à la racine), pas de dossier séparé hors web root.
- `QUEUE_CONNECTION=sync` en production (pas de worker persistant possible sur ce Terminal).
- Nouvelle base MySQL dédiée pour l'app (jamais réutiliser `existe5396_exister`, qui contient les vraies données de dons/bénévoles exclues de la migration pour raisons RGPD).
- Aucune clé réelle (CamPay, PayPal, mot de passe MySQL, `ADMIN_SEED_PASSWORD`) ne doit jamais être écrite dans un fichier suivi par git, ni réaffichée dans le chat après avoir été utilisée.
- Sauvegarde de l'ancien site (`tar czf ~/backup-ancien-site-*.tar.gz public_html/`) obligatoire avant toute suppression — c'est le plan de retour arrière.

---

### Task 1: Artefacts de déploiement (index.php aplati, protection des dossiers sensibles)

**Files:**
- Create: `deploy/production-index.php`
- Create: `deploy/deny-all.htaccess`
- Create: `deploy/exclude-list.txt`

**Interfaces:**
- Produces: `deploy/production-index.php` (le futur `public_html/index.php`, chemins sans `../`), `deploy/deny-all.htaccess` (contenu à copier dans chaque dossier non censé être public), `deploy/exclude-list.txt` (liste de motifs à exclure du paquet de déploiement — consommée par la Task 2).

- [ ] **[AGENT] Step 1: Créer `deploy/production-index.php`**

Copie de `public/index.php` avec les trois références `__DIR__.'/../...'` corrigées en `__DIR__.'/...'` (le fichier vit désormais à la racine de `public_html`, plus besoin de remonter d'un niveau) :

```php
<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/bootstrap/app.php';

$app->handleRequest(Request::capture());
```

- [ ] **Step 2: Créer `deploy/deny-all.htaccess`**

```
Require all denied
Deny from all
```

(Syntaxe Apache 2.4 en premier — `Require all denied` — avec repli `Deny from all` pour d'éventuelles configs 2.2 ; les deux lignes coexistent sans conflit.)

- [ ] **Step 3: Créer `deploy/exclude-list.txt`**

Les seeders (`database/seeders/CenterSeeder.php` etc., cf. commit `066dd0f`) lisent les images via `__DIR__.'/images/...'` au moment de `php artisan db:seed` — donc `database/seeders/images/` doit être uploadée avec le reste du code, ne pas l'exclure :

```
.git
.claude
.env
.env.example
node_modules
tests
docs
storage/framework/cache
storage/framework/sessions
storage/framework/views
storage/logs
public/build
public/index.php
public/.htaccess
```

(`public/build`, `public/index.php`, `public/.htaccess` sont exclus du paquet générique : la Task 2 les traite spécifiquement pour l'aplatissement.)

- [ ] **Step 4: Vérification locale de l'aplatissement**

```bash
rm -rf /tmp/exister-flatten-check
mkdir -p /tmp/exister-flatten-check
cp -r app bootstrap config database resources routes vendor artisan composer.json /tmp/exister-flatten-check/
cp -r public/build /tmp/exister-flatten-check/build
cp deploy/production-index.php /tmp/exister-flatten-check/index.php
cp public/.htaccess /tmp/exister-flatten-check/.htaccess
cp .env /tmp/exister-flatten-check/.env
cd /tmp/exister-flatten-check && php -S 127.0.0.1:8321 &
sleep 1
curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1:8321/
kill %1
```

Expected: `200` (ou `302` si redirection vers une page d'accueil — dans tous les cas, pas d'erreur 500 ni "file not found"). Confirme que la structure aplatie fonctionne avant de la déployer sur le vrai serveur.

- [ ] **Step 5: Commit**

```bash
git add deploy/production-index.php deploy/deny-all.htaccess deploy/exclude-list.txt
git commit -m "chore: artefacts de déploiement production (structure aplatie public_html)"
```

---

### Task 2: Script de packaging (build Vite + assemblage de l'arborescence à uploader)

**Files:**
- Create: `deploy/package.sh`

**Interfaces:**
- Consumes: `deploy/production-index.php`, `deploy/deny-all.htaccess`, `deploy/exclude-list.txt` (Task 1).
- Produces: `deploy/staging/` — arborescence prête à uploader telle quelle vers `public_html` (Task 4 la consomme).

- [ ] **[AGENT] Step 1: Écrire `deploy/package.sh`**

```bash
#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
STAGING_DIR="$ROOT_DIR/deploy/staging"

echo "==> Build des assets Vite"
cd "$ROOT_DIR"
npm run build

echo "==> Préparation de l'arborescence aplatie"
rm -rf "$STAGING_DIR"
mkdir -p "$STAGING_DIR"

rsync -a "$ROOT_DIR/" "$STAGING_DIR/" \
  --exclude-from="$ROOT_DIR/deploy/exclude-list.txt" \
  --exclude 'deploy' \
  --exclude 'public'

cp -r "$ROOT_DIR/public/build" "$STAGING_DIR/build"
cp "$ROOT_DIR/deploy/production-index.php" "$STAGING_DIR/index.php"
cp "$ROOT_DIR/public/.htaccess" "$STAGING_DIR/.htaccess"

for dir in app bootstrap config database resources routes storage; do
  cp "$ROOT_DIR/deploy/deny-all.htaccess" "$STAGING_DIR/$dir/.htaccess"
done

echo "==> Arborescence prête dans $STAGING_DIR"
du -sh "$STAGING_DIR"
```

- [ ] **Step 2: Rendre le script exécutable et le lancer**

```bash
chmod +x deploy/package.sh
./deploy/package.sh
```

Expected: le script se termine sans erreur, affiche la taille de `deploy/staging/`, et `ls deploy/staging/` montre `index.php`, `.htaccess`, `build/`, `app/` (avec un `.htaccess` dedans), `vendor/` **absent** (installé côté serveur à la Task 5, pas uploadé).

- [ ] **Step 3: Vérifier qu'aucun `vendor/` ni `.env` ne s'est glissé dans le paquet**

```bash
test ! -d deploy/staging/vendor && echo "OK: pas de vendor/"
test ! -f deploy/staging/.env && echo "OK: pas de .env"
```

Expected: les deux `echo "OK: ..."` s'affichent.

- [ ] **Step 4: Commit**

```bash
git add deploy/package.sh
git commit -m "chore: script de packaging pour le déploiement production"
```

(`deploy/staging/` lui-même n'est jamais commité — vérifier qu'il est dans `.gitignore` ; l'ajouter sinon : `echo 'deploy/staging/' >> .gitignore`, puis committer ce `.gitignore` séparément si modifié.)

---

### Task 3: Sauvegarde et vidage de l'ancien site

**Files:** aucun (opérations serveur uniquement, aucun fichier du dépôt modifié)

**Interfaces:**
- Produces (état serveur) : `public_html` vide et sauvegardé, prêt à recevoir le nouveau code (Task 4 en dépend).

- [ ] **[HUMAIN] Step 1: Sauvegarder l'ancien site**

Commande à coller dans le Terminal cPanel :

```
tar czf ~/backup-ancien-site-20260829.tar.gz public_html/
```

Expected: la commande se termine sans erreur. Vérifier avec :

```
ls -la ~/backup-ancien-site-20260829.tar.gz
```

Expected: un fichier de plusieurs Mo (l'ancien site fait ~2 Mo de code + le dump SQL de ~5,6 Ko qui traîne dedans). Coller la sortie de cette vérification avant de continuer.

- [ ] **[HUMAIN] Step 2: Vider `public_html`**

Une fois la sauvegarde confirmée (Step 1 validé) :

```
rm -rf public_html/*
```

Expected: aucune erreur. Vérifier avec `ls -la public_html/` — doit être vide (à part `.` et `..`).

---

### Task 4: Upload du code applicatif

**Files:** aucun fichier du dépôt modifié (opération réseau)

**Interfaces:**
- Consumes: `deploy/staging/` (Task 2), `public_html` vide (Task 3).
- Produces (état serveur) : `public_html` contient l'app Laravel aplatie, sans `vendor/` ni `.env` (ajoutés aux tâches suivantes).

- [ ] **[AGENT] Step 1: Uploader `deploy/staging/` vers `public_html` via SFTP**

Utiliser le sous-compte SFTP `sshexiste5396_ad` (déjà utilisé pour la migration de données réelles) pour transférer récursivement le contenu de `deploy/staging/` vers `/home/existe5396/public_html/` (chemin accessible depuis ce sous-compte, confirmé lors de la migration de données — son `public_html` est bien celui du domaine principal).

- [ ] **Step 2: Vérifier le transfert**

Lister le contenu distant après upload (ex. `sftp` en mode batch avec `ls public_html`) et confirmer que `index.php`, `.htaccess`, `build/`, `app/`, `composer.json`, `artisan` sont bien présents, et qu'aucun `vendor/` ni `.env` n'y figure.

---

### Task 5: Installation des dépendances PHP côté serveur

**Files:** aucun fichier du dépôt modifié

**Interfaces:**
- Consumes: code applicatif uploadé (Task 4).
- Produces (état serveur) : `public_html/vendor/` peuplé et protégé (consommé par Task 7, qui a besoin de l'autoload Composer).

- [ ] **[HUMAIN] Step 1: Installer les dépendances**

```
composer install --no-dev --optimize-autoloader
```

Expected: Composer télécharge et installe les paquets sans erreur (peut prendre 1-2 minutes). Coller la fin de la sortie (les dernières lignes, notamment s'il y a des erreurs de "requires" ou d'extensions manquantes).

- [ ] **[HUMAIN] Step 2: Protéger `vendor/`**

```
cp deny-all-vendor.htaccess vendor/.htaccess 2>/dev/null || echo "Require all denied" > vendor/.htaccess
```

Expected: pas d'erreur. Vérifier avec `cat vendor/.htaccess` — doit afficher `Require all denied`.

---

### Task 6: Configuration `.env` production

**Files:** aucun fichier du dépôt modifié — un `.env` est écrit uniquement sur le serveur, jamais commité.

**Interfaces:**
- Consumes: valeurs réelles fournies par l'utilisateur **au moment de l'exécution de cette tâche** (identifiants MySQL de la nouvelle base créée dans cPanel, `CAMPAY_USERNAME`/`CAMPAY_PASSWORD`, `PAYPAL_CLIENT_ID`/`PAYPAL_CLIENT_SECRET`/`PAYPAL_WEBHOOK_ID`, `ADMIN_SEED_PASSWORD` — jamais avant, jamais stockées dans ce plan ni dans le dépôt).
- Produces (état serveur) : `public_html/.env` complet (consommé par Task 7).

- [ ] **Step 1: Créer la nouvelle base MySQL**

L'utilisateur crée, via l'interface cPanel "MySQL Databases", une base dédiée (ex. `existe5396_exister_v2`) avec un utilisateur MySQL et un mot de passe, et transmet ces trois valeurs (nom de base, utilisateur, mot de passe) au moment d'exécuter cette tâche.

- [ ] **Step 2: Collecter les valeurs réelles**

L'utilisateur transmet, une à une, dans la session d'exécution (pas avant) : les identifiants MySQL de l'étape précédente, les clés CamPay production, les clés PayPal live, et le mot de passe admin souhaité (`ADMIN_SEED_PASSWORD`).

- [ ] **[AGENT] Step 3: Composer le fichier `.env` localement (hors dépôt git)**

Partir de `.env.example` du dépôt et appliquer ces valeurs (celles ci-dessous sont fixes, indépendantes des secrets utilisateur) :

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://exister-org.com
APP_LOCALE=fr
APP_FALLBACK_LOCALE=fr
APP_FAKER_LOCALE=fr_FR
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
QUEUE_CONNECTION=sync
MAIL_MAILER=smtp
MAIL_HOST=mail.exister-org.com
MAIL_PORT=587
MAIL_ENCRYPTION=tls
CAMPAY_BASE_URL=https://api.campay.net
PAYPAL_BASE_URL=https://api-m.paypal.com
```

Les champs `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `CAMPAY_USERNAME`, `CAMPAY_PASSWORD`, `PAYPAL_CLIENT_ID`, `PAYPAL_CLIENT_SECRET`, `PAYPAL_WEBHOOK_ID`, `ADMIN_SEED_PASSWORD` sont remplis avec les valeurs collectées au Step 2. Le fichier est écrit dans un chemin temporaire hors du dépôt (ex. `/tmp/exister-production.env`), jamais dans le répertoire du projet.

- [ ] **[AGENT] Step 4: Uploader le `.env` via SFTP**

Transférer `/tmp/exister-production.env` vers `public_html/.env`, puis supprimer le fichier temporaire local :

```bash
rm -f /tmp/exister-production.env
```

- [ ] **[HUMAIN] Step 5: Vérifier la présence du fichier (sans en afficher le contenu)**

```
ls -la .env
```

Expected: le fichier existe, avec une taille non nulle. Ne pas coller le contenu du fichier dans le chat.

---

### Task 7: Bootstrap de l'application (clé, stockage, migrations, données réelles)

**Files:** aucun fichier du dépôt modifié

**Interfaces:**
- Consumes: `.env` complet (Task 6), `vendor/` installé (Task 5).
- Produces (état serveur) : base de données migrée et peuplée des vraies données, médias liés (consommé par Task 8 et la vérification finale, Task 9).

- [ ] **[HUMAIN] Step 1: Générer la clé d'application**

```
artisan key:generate --force
```

Expected: message de confirmation "Application key set successfully."

- [ ] **[HUMAIN] Step 2: Lier le stockage public**

```
artisan storage:link
```

Expected: "The [public/storage] link has been connected to [storage/app/public]." (le lien se crée à la racine de `public_html` puisque c'est la nouvelle racine web).

- [ ] **[HUMAIN] Step 3: Exécuter les migrations**

```
artisan migrate --force
```

Expected: liste des migrations exécutées sans erreur (une quarantaine de fichiers de migration). Coller la sortie complète pour vérification.

- [ ] **[HUMAIN] Step 4: Peupler les vraies données**

```
artisan db:seed --force
```

Expected: la liste des seeders s'exécute (`AdminUserSeeder`, `SettingSeeder`, `CenterSeeder`, `ProjectSeeder`, `PageSeeder`, `TeamMemberSeeder`, etc.) sans erreur. Coller la sortie complète.

---

### Task 8: Cache de production

**Files:** aucun fichier du dépôt modifié

**Interfaces:**
- Consumes: application bootstée (Task 7).
- Produces (état serveur) : site prêt à recevoir du trafic réel (consommé par Task 9, la vérification finale).

- [ ] **[HUMAIN] Step 1: Mettre en cache la configuration**

```
artisan config:cache
```

- [ ] **[HUMAIN] Step 2: Mettre en cache les routes**

```
artisan route:cache
```

- [ ] **[HUMAIN] Step 3: Mettre en cache les vues**

```
artisan view:cache
```

Expected pour chacune : message de succès, aucune erreur (une erreur ici indique typiquement un problème dans le `.env` de la Task 6 — dans ce cas, revenir corriger le `.env` avant de recacher).

---

### Task 9: Vérification finale

**Files:** aucun fichier du dépôt modifié

**Interfaces:**
- Consumes: site en ligne (Task 8).

- [ ] **[AGENT] Step 1: Vérifier les pages publiques**

```bash
curl -s -o /dev/null -w "accueil: %{http_code}\n" https://exister-org.com/
curl -s -o /dev/null -w "projets: %{http_code}\n" https://exister-org.com/projets
curl -s -o /dev/null -w "a-propos: %{http_code}\n" https://exister-org.com/a-propos
curl -s https://exister-org.com/a-propos | grep -o "Biloa Ludovic" | head -1
curl -s https://exister-org.com/ | grep -c "storage/"
```

Expected: `200` pour les trois pages, "Biloa Ludovic" trouvé (confirme les vraies données de commit `066dd0f`), au moins une URL `storage/` trouvée (confirme les médias réels liés).

- [ ] **[AGENT] Step 2: Vérifier le HTTPS**

```bash
curl -sI https://exister-org.com/ | head -1
```

Expected: `HTTP/2 200` ou équivalent, pas d'avertissement de certificat.

- [ ] **[HUMAIN] Step 3: Vérifier la connexion admin**

Se connecter sur `https://exister-org.com/admin` avec le compte `admin@exister-org.com` et le mot de passe défini au Task 6. Confirmer l'accès au tableau de bord Filament.

- [ ] **[HUMAIN] Step 4: Test d'un flux de paiement réel à faible montant**

Effectuer un don réel de faible montant (ex. 500 XAF via CamPay, ou 1€ via PayPal) pour confirmer que les clés de production fonctionnent de bout en bout (webhook reçu, don marqué confirmé, email de reçu envoyé). Rembourser/annuler ensuite si les plateformes le permettent, ou accepter ce montant comme premier don réel de test.

---

## Notes d'exécution

- Chaque tâche **[HUMAIN]** doit être confirmée (sortie collée dans le chat) avant de passer à la suivante — ne pas enchaîner plusieurs commandes serveur sans vérification intermédiaire.
- La Task 6 ne démarre que lorsque l'utilisateur est prêt à fournir les vraies clés — ne pas la déclencher en avance de phase.
- En cas d'échec à n'importe quelle étape après la Task 3 : la sauvegarde de la Task 3 permet de restaurer l'ancien site (`tar xzf ~/backup-ancien-site-20260829.tar.gz -C public_html/` après avoir vidé `public_html`).
