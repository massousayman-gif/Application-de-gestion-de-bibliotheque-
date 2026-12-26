#!/bin/sh
# Démarrage de l'application en production (Railway) :
#  1. variables de production
#  2. migrations de la base (avec réessais si MySQL n'est pas encore prêt)
#  3. données de démonstration SEULEMENT si la base est vide
#  4. génération des clés JWT (ignorées si déjà présentes)
#  5. serveur PHP sur 0.0.0.0:$PORT (API + site React)
set -e

cd /app/backend

export APP_ENV=prod
export APP_DEBUG=0

if [ -z "$APP_SECRET" ]; then
  export APP_SECRET=$(php -r 'echo bin2hex(random_bytes(20));')
fi

echo "== 1/4 Migration de la base =="
tries=0
until php bin/console doctrine:migrations:migrate -n --no-ansi; do
  tries=$((tries + 1))
  if [ "$tries" -ge 10 ]; then
    echo "Base injoignable apres $tries essais."
    exit 1
  fi
  echo "Base pas encore prete, nouvel essai dans 5s... ($tries/10)"
  sleep 5
done

echo "== 2/4 Donnees de demonstration (si base vide) =="
php bin/console app:seed-if-empty --no-ansi

echo "== 3/4 Cles JWT =="
php bin/console lexik:jwt:generate-keypair --skip-if-exists -n --no-ansi

echo "== 4/4 Serveur PHP sur 0.0.0.0:${PORT} =="
exec php -S 0.0.0.0:${PORT} -t public public/router.php
