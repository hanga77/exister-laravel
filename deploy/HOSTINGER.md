# Déploiement sur Hostinger (existerweb.org)

Le site quitte l'hébergement Camoo (`exister-org.com`) pour Hostinger, sous le domaine `existerweb.org`. Ce document décrit la première installation, puis les mises à jour. Les causes de pannes et les commandes de diagnostic sont les mêmes que chez Camoo : voir [README.md](README.md).

## Organisation sur le serveur

| Dossier | Contenu |
|---|---|
| `~/domains/existerweb.org/exister` | Le code Laravel complet, avec le `.env`, `vendor/` et `storage/`. Il n'est pas accessible depuis le web. |
| `~/domains/existerweb.org/public_html` | Le dossier servi par le site : `index.php`, `.htaccess`, `build/`, `css/`, `js/`, `fonts/`, `images/`, `robots.txt`, `favicon.ico`. |
| `public_html/storage` | Lien vers `../exister/storage/app/public`, créé par `php artisan storage:link`. |

`public_html/index.php` n'est pas celui de `public/` : c'est [hostinger/index.php](hostinger/index.php). Il va chercher le code dans `../exister/` et indique à Laravel que le dossier public est `public_html`.

Différence avec Camoo : chez Hostinger, PHP et composer fonctionnent en SSH. On lance donc `php artisan …` normalement, et toutes les commandes peuvent se lancer depuis le Mac.

## Première installation

### 1. Préparer l'hébergement (hPanel)

1. **Sites web** : ajoutez le domaine `existerweb.org`.
2. **Avancé → Configuration PHP** : choisissez PHP 8.2 ou plus récent. Mettez `upload_max_filesize` et `post_max_size` à `20M` au moins, pour les rapports PDF.
3. **Sécurité → SSL** : activez le certificat gratuit de `existerweb.org`.
4. **Bases de données → MySQL** : créez une base et un utilisateur. Notez les trois valeurs : base, utilisateur, mot de passe.
5. **Avancé → Accès SSH** : activez SSH et notez l'identifiant (`uXXXXXXXXX`), l'adresse IP et le port (`65002`).

### 2. Récupérer les données chez Camoo

Ces données ne sont pas dans le dépôt Git.

- **Base de données** : dans phpMyAdmin chez Camoo, sélectionnez la base → **Exporter** → Exécuter.
- **Fichiers envoyés depuis le panel** (logos, photos, rapports) : téléchargez le dossier `~/exister/storage/app/public/`.
- **`.env` de Camoo** : relevez `APP_KEY` et les identifiants CamPay, PayPal, Facebook et mail. Ne collez jamais ce fichier dans une conversation ni dans un ticket.

### 3. Préparer le paquet sur le Mac

Le paquet contient deux dossiers, `exister/` et `public_html/` :

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
```

- Dans `exister/`, copiez `app/ bootstrap/ config/ database/ lang/ resources/ routes/ storage/ vendor/ artisan composer.json composer.lock`, plus `.env.example`. Excluez les `*.log` de `storage/logs` et les `*.php` de `bootstrap/cache`.
- Dans `public_html/`, copiez le contenu de `public/`, sauf le lien `storage`. Remplacez ensuite `index.php` par [hostinger/index.php](hostinger/index.php).
- Ne mettez jamais dans le paquet `.env`, `node_modules/`, `tests/`, `docs/`, `.git/`.

Compressez les deux dossiers ensemble dans un seul zip.

### 4. Envoyer et extraire

hPanel → **Gestionnaire de fichiers** → `domains/existerweb.org/` : envoyez le zip, puis **Extraire**.

- Si `public_html` contenait la page par défaut de Hostinger (`default.php` ou `index.html`), supprimez-la.
- Supprimez le zip après l'extraction.

### 5. Créer le `.env`

Dans `exister/`, copiez `.env.example` sous le nom `.env`, puis remplissez :

| Variable | Valeur |
|---|---|
| `APP_KEY` | **celle du `.env` de Camoo.** Une nouvelle clé déconnecterait tout le monde et rendrait illisibles les données chiffrées. |
| `APP_URL` | `https://existerweb.org` (déjà dans le modèle) |
| `PUBLIC_PATH` | `/home/uXXXXXXXXX/domains/existerweb.org/public_html` |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | la base créée à l'étape 1 |
| `CAMPAY_*`, `PAYPAL_*`, `FACEBOOK_*`, `MAIL_*` | les mêmes valeurs que chez Camoo, sauf `PAYPAL_WEBHOOK_ID` (étape 8) |

Les autres réglages (`APP_DEBUG=false`, langues, etc.) sont expliqués dans [README.md](README.md), section « `.env` du serveur ».

### 6. Importer la base et les fichiers

- phpMyAdmin chez Hostinger → la nouvelle base → **Importer** : le fichier exporté chez Camoo.
- Déposez le contenu du dossier `storage/app/public/` récupéré chez Camoo dans `exister/storage/app/public/`.

### 7. Commandes de mise en service

```bash
ssh -p 65002 uXXXXXXXXX@adresse.ip
cd ~/domains/existerweb.org/exister
php artisan migrate --force
php artisan storage:link
php artisan filament:assets
php artisan optimize:clear
php artisan paiements:diagnostic
```

`ls -la ../public_html` doit montrer `storage -> …/exister/storage/app/public`.

### 8. Services externes

- **PayPal** (developer.paypal.com, application Live) : créez un webhook vers `https://existerweb.org/…` (même chemin que l'ancien webhook), puis reportez son identifiant dans `PAYPAL_WEBHOOK_ID`.
- **CamPay** : remplacez l'ancien domaine par `existerweb.org` dans les adresses de retour et de webhook.
- **Facebook** : ajoutez `existerweb.org` aux domaines de l'application.
- **Ancien domaine** : si `exister-org.com` reste à l'ONG, redirigez-le en 301 vers `https://existerweb.org`. Les liens existants et le référencement sont ainsi conservés.

Après tout changement du `.env` : `php artisan optimize:clear`.

### 9. Vérifier

- `https://existerweb.org` s'affiche avec ses styles, et les photos se chargent.
- `https://existerweb.org/admin` : la connexion admin fonctionne. L'identifiant reste `admin@exister-org.com`, qui ne dépend pas du domaine.
- Un rapport PDF s'ouvre dans la liseuse.
- Faites un petit don de test en Mobile Money, puis un autre avec PayPal.

## Mises à jour (à chaque déploiement)

Depuis le Mac, dans le dossier du projet :

```bash
HOSTINGER_SSH=uXXXXXXXXX@adresse.ip ./deploy/deployer-hostinger.sh
```

Le script compile les CSS/JS. Il envoie ensuite le code vers `exister/` et `public/build/` vers `public_html/build/`. Enfin, il lance sur le serveur `composer install --no-dev`, `php artisan migrate --force` et `php artisan optimize:clear`. Il ne touche jamais au `.env`, à `storage/` ni à `public_html/index.php`.

Il reste à faire à la main, selon ce qui a changé :

| Changement | Commande en plus (en SSH, dans `exister/`) |
|---|---|
| Nouveaux seeders ou nouvelles photos de seeders | `php artisan db:seed --force` |
| Mise à jour de Filament | `php artisan filament:assets` |
| Fichiers de `public/` hors `build/` (images, `robots.txt`, `.htaccess`) | les envoyer à la main dans `public_html/` |
