#!/usr/bin/env bash
# Déploie le site sur l'hébergement cPanel (Camoo) depuis le Mac.
#
#   ./deploy/deployer.sh
#
# Le code va dans ~/exister, les fichiers publics compilés dans ~/public_html/build.
# Ne touche jamais au .env, à storage/ ni à vendor/ du serveur.
set -euo pipefail

SERVEUR="sshexiste5396_ad@ftp-22.camoo.hosting"
cd "$(dirname "$0")/.."

echo "1/3 Compilation des fichiers CSS/JS…"
npm run build

echo "2/3 Envoi du code vers ~/exister…"
# Pas de --delete ici : il effacerait sur le serveur des fichiers propres à la production.
rsync -avz app config database lang resources routes "$SERVEUR:~/exister/"

echo "3/3 Envoi des fichiers compilés vers ~/public_html/build…"
rsync -avz --delete public/build/ "$SERVEUR:~/public_html/build/"
# Copie aussi dans ~/exister/public/build : si PUBLIC_PATH manque dans le .env du serveur,
# Laravel lit ce manifest-là et la page référencerait d'anciens fichiers CSS/JS.
rsync -avz --delete public/build/ "$SERVEUR:~/exister/public/build/"

cat <<'FIN'

Envoi terminé.

Une seule fois : le .env du serveur doit contenir
  PUBLIC_PATH=/home/existe5396/public_html
(sinon Laravel cherche les fichiers publics dans ~/exister/public).

Dans le terminal cPanel, lancez une commande à la fois :

  cd /home/existe5396/exister
  artisan migrate --force
  artisan optimize:clear

optimize:clear est indispensable : rsync conserve la date des fichiers, et sans
lui Laravel peut continuer à servir d'anciennes versions des pages.
FIN
