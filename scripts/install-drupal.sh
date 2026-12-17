#!/usr/bin/env bash
# Erstinstallation von Drupal (Entwicklung). Voraussetzung: `docker compose up -d` läuft.
# Das Admin-Passwort wird zufällig erzeugt und einmalig ausgegeben.
set -euo pipefail
cd "$(dirname "$0")/.."
PASS=$(head -c 12 /dev/urandom | base64 | tr -d '/+=')
docker compose exec -u root php sh -c '
  mkdir -p /opt/drupal/private; chmod u+w web/sites/default
  [ -d vendor ] || composer install --no-interaction
  vendor/bin/drush site:install minimal \
    --db-url="mysql://drupal:$(cat /run/secrets/drupal_db_password)@drupal-db/drupal" \
    --account-name=admin --account-pass="'"$PASS"'" --site-name="Drupal Center" -y'
echo "Admin-Login: admin / $PASS  (jetzt notieren, wird nicht gespeichert)"
