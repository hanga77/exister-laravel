# Déploiement en production

Le site tourne sur un hébergement mutualisé cPanel chez Camoo (`exister-org.com`). Ce document explique comment mettre à jour le site, ce qu'il faut régler une seule fois, et comment diagnostiquer les pannes déjà rencontrées.

> **Migration en cours vers Hostinger (`existerweb.org`)** : voir [HOSTINGER.md](HOSTINGER.md). Ce document reste valable pour Camoo et pour le diagnostic des pannes.

## Organisation sur le serveur

| Dossier | Contenu |
|---|---|
| `/home/existe5396/exister` | Le code Laravel complet, avec le `.env`, `vendor/` et `storage/`. Il n'est pas accessible depuis le web. |
| `/home/existe5396/public_html` | Le dossier servi par le site : `index.php`, `.htaccess`, `build/` (CSS/JS compilés), `css/`, `js/` et `fonts/` du panel, `images/`. |
| `public_html/storage` | Lien vers `../exister/storage/app/public`. C'est par lui que passent les fichiers envoyés (logos, photos, rapports). |

Laravel doit savoir que son dossier public est `public_html` et non `exister/public`. C'est le rôle de `PUBLIC_PATH` dans le `.env` (voir plus bas).

## Les deux terminaux

**Le terminal cPanel (CSHIELD)**, dans cPanel → Avancé → Terminal, sert à lancer les commandes Laravel. Il est restreint :

- on tape `artisan …` directement, **sans** `php` devant ;
- `tinker` et les commandes interactives sont bloqués ;
- `~` ne fonctionne pas : il faut écrire le chemin complet, par exemple `cd /home/existe5396/exister` ;
- il faut lancer **une commande à la fois** ;
- `cat` coupe parfois le début des lignes. Pour lire le `.env`, utilisez plutôt le gestionnaire de fichiers de cPanel.

**SSH depuis le Mac** (`ssh sshexiste5396_ad@ftp-22.camoo.hosting`) donne un vrai shell. On y modifie des fichiers (`sed`, `cp`), et c'est par là que passe `rsync`. En revanche, **PHP n'y fonctionne pas** (erreurs `GLIBC`) : les commandes `artisan` se lancent dans CSHIELD.

## Mise à jour du site (à chaque déploiement)

1. Sur le Mac, depuis le dossier du projet :

   ```bash
   ./deploy/deployer.sh
   ```

   Le script compile les CSS/JS, puis envoie `app/`, `config/`, `database/`, `lang/`, `resources/` et `routes/` vers `~/exister`. Il envoie aussi `public/build/` vers `~/public_html/build/` et `~/exister/public/build/`. Il ne touche jamais au `.env`, à `storage/` ni à `vendor/`. Le mot de passe SSH est demandé à chaque envoi.

2. Dans le terminal cPanel, une commande à la fois :

   ```
   cd /home/existe5396/exister
   artisan migrate --force
   artisan optimize:clear
   ```

   **`optimize:clear` est indispensable.** `rsync` conserve la date d'origine des fichiers. Sans ce nettoyage, Laravel peut continuer à servir les anciennes versions compilées des pages.

3. Selon ce qui a changé :

   | Changement | Commande en plus |
   |---|---|
   | Nouveaux seeders ou nouvelles photos dans `database/seeders/images/` | `artisan db:seed --force` (sans effet sur les données existantes) |
   | Mise à jour de Filament | `artisan filament:assets` |
   | `composer.json` / `composer.lock` modifiés | envoyer ces deux fichiers, puis `composer install --no-dev --optimize-autoloader` |

4. Rechargez le site avec Cmd+Maj+R pour ne pas garder l'ancienne feuille de style en cache.

## Réglages à faire une seule fois

### `.env` du serveur (`/home/existe5396/exister/.env`)

| Variable | Valeur | Pourquoi |
|---|---|---|
| `APP_ENV` / `APP_DEBUG` | `production` / `false` | Ne jamais afficher les erreurs détaillées aux visiteurs. |
| `APP_URL` | `https://exister-org.com` | Adresses des liens, des fichiers et des cookies de session. |
| `PUBLIC_PATH` | `/home/existe5396/public_html` | Sans lui, Laravel lit d'anciens CSS dans `exister/public` et crée ses liens au mauvais endroit. |
| `APP_LOCALE` / `APP_FALLBACK_LOCALE` | `fr` / `en` | Avec `fr` en langue de secours, les textes non traduits du panel s'affichent en code brut (`filament-panels::…`). |
| `CAMPAY_BASE_URL` | `https://www.campay.net` | `api.campay.net` n'existe pas. |
| `CAMPAY_USERNAME`, `CAMPAY_PASSWORD` | identifiants **de production** CamPay | Paiements Mobile Money. |
| `PAYPAL_BASE_URL` | `https://api-m.paypal.com` | API PayPal de production (pas `sandbox`). |
| `PAYPAL_CLIENT_ID`, `PAYPAL_CLIENT_SECRET` | application **Live** sur developer.paypal.com | Sans le secret, tous les dons PayPal échouent. |
| `PAYPAL_WEBHOOK_ID` | identifiant du webhook Live | Confirmation automatique des dons PayPal. |
| `ADMIN_SEED_PASSWORD` | mot de passe entre guillemets | Utilisé seulement à la création du compte admin. Sans guillemets, `#` et `$` le tronquent. |

Pour modifier une ligne sans éditeur, depuis le Mac, après une sauvegarde automatique :

```bash
ssh sshexiste5396_ad@ftp-22.camoo.hosting 'cd ~/exister && cp .env .env.sauvegarde && sed -i "s|^CAMPAY_BASE_URL=.*|CAMPAY_BASE_URL=https://www.campay.net|" .env && grep -n "^CAMPAY_BASE_URL" .env'
```

Après toute modification du `.env`, lancez `artisan optimize:clear` dans CSHIELD.

### `public_html/.htaccess`

Ajoutez tout en haut, pour la liseuse PDF des rapports. Son fichier `.mjs` doit être servi comme du JavaScript :

```
<IfModule mod_mime.c>
    AddType text/javascript .mjs
</IfModule>
```

### Lien `storage` et fichiers du panel

```
cd /home/existe5396/exister
artisan storage:link
artisan filament:assets
```

`ls -la` dans `public_html` doit montrer `storage -> ../exister/storage/app/public`.

### Limites d'envoi de fichiers

`php config` dans CSHIELD affiche `upload_max_filesize` et `post_max_size`. Pour les rapports PDF (20 Mo maximum), mettez ces deux valeurs à `20M` au moins dans cPanel → MultiPHP INI Editor.

## Commandes de diagnostic

Elles s'exécutent dans CSHIELD. Aucune n'affiche de secret.

| Commande | Rôle |
|---|---|
| `artisan admin:diagnostic --mot-de-passe=…` | Vérifie le compte admin (existence, rôle, mot de passe), `APP_URL` et la configuration de session. |
| `artisan admin:mot-de-passe --mot-de-passe=…` | Redéfinit le mot de passe d'un compte (`--email=` pour un autre compte que l'admin). Changez-le ensuite depuis le panel, car il reste dans l'historique du terminal. |
| `artisan paiements:diagnostic` | Vérifie la configuration CamPay et PayPal, et tente seulement de s'authentifier. Aucun paiement n'est créé. |
| `artisan media:rendre-publics` | Déplace vers le disque public les fichiers du panel restés sur le disque privé. Si un dossier est illisible, renvoyez le fichier depuis le panel. |
| `artisan config:show exister` | Affiche `public_path` et les autres réglages propres au site. |

Les erreurs du site (dont les échecs de paiement, avec leur cause) sont écrites dans `storage/logs/laravel.log`. Consultez la fin avec `tail -n 40 storage/logs/laravel.log` depuis `/home/existe5396/exister`.

## Pannes déjà rencontrées

| Symptôme | Cause | Solution |
|---|---|---|
| Menu sans espacement, bouton « Faire un don » déformé | Laravel lit l'ancien `manifest.json` de `exister/public/build` | `PUBLIC_PATH` dans le `.env`, puis `optimize:clear` |
| Une page garde son ancienne version après un déploiement | Vues compilées en cache : `rsync` conserve les dates | `artisan optimize:clear` |
| Logo ou fichier envoyé introuvable (404 sur `/storage/…`) | Fichier enregistré sur le disque privé (corrigé dans `config/filament.php`), ou lien `storage` manquant | `artisan media:rendre-publics`, sinon renvoyer le fichier depuis le panel ; vérifier le lien `storage` |
| Rapport : « Impossible d'afficher ce rapport » | PDF introuvable (ligne précédente) ou `.mjs` mal servi | Renvoyer le PDF ; ajouter les lignes `.mjs` au `.htaccess` |
| Texte brut `auth.failed`, `validation.required` | Fichiers de traduction absents | Envoyer `lang/` (le script le fait), puis `optimize:clear` |
| Texte brut `filament-panels::…` dans le panel | Langue de secours `fr` | `APP_FALLBACK_LOCALE=en` |
| Dons Mobile Money impossibles | `CAMPAY_BASE_URL` incorrect ou identifiants refusés | `artisan paiements:diagnostic` |
| Dons PayPal impossibles | `PAYPAL_CLIENT_SECRET` vide ou application sandbox | `artisan paiements:diagnostic` |
| L'admin ne peut pas se connecter | Mot de passe différent de `ADMIN_SEED_PASSWORD` (le seeder ne l'écrase jamais) | `artisan admin:diagnostic`, puis `artisan admin:mot-de-passe` |
| Pages qui ne chargent pas ou mettent 30 s, par moments | Lenteur ou coupure de l'hébergement (constaté le 9 octobre vers 16 h) : même `robots.txt`, qu'Apache sert sans Laravel, ralentit | Si `https://exister-org.com/robots.txt` est lent aussi, ce n'est pas le site : contacter le support Camoo avec l'heure |
| `php` en SSH : erreurs `GLIBC` | Binaire PHP du shell SSH incompatible | Lancer `artisan` dans CSHIELD |

## Retour arrière

- **`.env`** : chaque modification par la commande `sed` ci-dessus laisse une copie dans `.env.sauvegarde`. Pour la restaurer : `ssh sshexiste5396_ad@ftp-22.camoo.hosting 'cd ~/exister && cp .env.sauvegarde .env'`.
- **Base de données** : avant toute opération risquée (`migrate:fresh`, suppressions en masse), faites un export dans phpMyAdmin (base → Exporter → Exécuter).
- **Code** : revenez au commit voulu avec `git checkout <commit>`, puis relancez `./deploy/deployer.sh` et `artisan optimize:clear`.

## À ne jamais faire

- Committer un `.env` ou un `.env.example` contenant de vraies valeurs. `.env.example` ne doit contenir que des champs vides.
- Coller le contenu du `.env` dans une conversation ou un ticket.
- Lancer `rsync --delete` sur le code : cela effacerait des fichiers propres au serveur.
- Changer `APP_KEY` sans préparation : tout le monde serait déconnecté et les données chiffrées deviendraient illisibles.
- Lancer `artisan migrate:fresh` sans export préalable de la base : cette commande efface toutes les données.
