#!/usr/bin/env bash
# Erzeugt fehlende Secret-Dateien mit zufälligen Werten. Überschreibt nie Bestehendes.
set -euo pipefail
cd "$(dirname "$0")/../secrets"
for name in drupal_db_password drupal_hash_salt redis_password synapse_db_password \
            synapse_registration_secret synapse_macaroon_secret synapse_form_secret; do
  if [ ! -s "$name" ]; then
    (umask 077; head -c 48 /dev/urandom | base64 | tr -d '\n=+/' | head -c 48 > "$name")
    echo "erzeugt: secrets/$name"
  fi
done
