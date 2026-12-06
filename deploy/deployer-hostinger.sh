#!/usr/bin/env bash
# Met à jour le site sur Hostinger (existerweb.org) depuis le Mac.
#
#   HOSTINGER_SSH=uXXXXXXXXX@adresse.ip ./deploy/deployer-hostinger.sh
#
# L'identifiant et l'adresse sont dans hPanel > Avancé > Accès SSH.
# Le code va dans ~/domains/existerweb.org/exister, les fichiers compilés dans
# ~/domains/existerweb.org/public_html/build. Ne touche jamais au .env, à storage/
# ni à public_html/index.php du serveur.
set -euo pipefail

: "${HOSTINGER_SSH:?Définissez HOSTINGER_SSH=uXXXXXXXXX@adresse.ip (hPanel > Avancé > Accès SSH)}"
PORT="${HOSTINGER_PORT:-65002}"
DOSSIER="domains/existerweb.org"
SSH="ssh -p $PORT"
cd "$(dirname "$0")/.."

echo "1/4 Compilation des fichiers CSS/JS…"
npm run build

echo "2/4 Envoi du code vers ~/$DOSSIER/exister…"
# Pas de --delete : il effacerait sur le serveur des fichiers propres à la production.
rsync -avz -e "$SSH" app config database lang resources routes artisan composer.json composer.lock \
  "$HOSTINGER_SSH:$DOSSIER/exister/"

echo "3/4 Envoi des fichiers compilés vers ~/$DOSSIER/public_html/build…"
rsync -avz --delete -e "$SSH" public/build/ "$HOSTINGER_SSH:$DOSSIER/public_html/build/"

echo "4/4 Dépendances, migrations et vidage des caches…"
# Chez Hostinger, PHP et composer fonctionnent en SSH.
$SSH "$HOSTINGER_SSH" "cd $DOSSIER/exister \
  && composer install --no-dev --optimize-autoloader --no-interaction \
  && php artisan migrate --force \
  && php artisan optimize:clear"

echo
echo "Déploiement terminé. Rechargez https://existerweb.org avec Cmd+Maj+R."
