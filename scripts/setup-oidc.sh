#!/usr/bin/env bash
# Richtet Drupal als OIDC-Provider für Synapse ein (idempotent). Siehe ADR-0010.
set -euo pipefail
cd "$(dirname "$0")/.."
source .env
docker compose exec -e MATRIX_HOST="$MATRIX_HOST" php sh -c '
  set -e
  vendor/bin/drush en simple_oauth consumers dc_oidc -y
  # Ohne diese Berechtigung können normale Nutzer die SSO-Anfrage von Synapse nur ablehnen
  # (access_denied); nur Administratoren kämen durch. Im Ende-zu-Ende-Test gefunden (ADR-0022).
  vendor/bin/drush role:perm:add authenticated "grant simple_oauth codes" -y
  mkdir -p /opt/drupal/private/keys
  [ -f /opt/drupal/private/keys/private.key ] || vendor/bin/drush simple-oauth:generate-keys /opt/drupal/private/keys
  chmod 600 /opt/drupal/private/keys/*.key
  vendor/bin/drush config:set simple_oauth.settings public_key /opt/drupal/private/keys/public.key -y
  vendor/bin/drush config:set simple_oauth.settings private_key /opt/drupal/private/keys/private.key -y
  vendor/bin/drush php:eval "
    \$s = trim(file_get_contents(\"/run/secrets/synapse_oidc_client_secret\"));
    \$st = \\Drupal::entityTypeManager()->getStorage(\"consumer\");
    \$c = \$st->loadByProperties([\"client_id\" => \"synapse\"]);
    \$c = \$c ? reset(\$c) : \$st->create([\"client_id\" => \"synapse\"]);
    \$c->set(\"label\", \"Matrix (Synapse)\");
    \$c->set(\"secret\", \$s);
    \$c->set(\"confidential\", TRUE);
    \$c->set(\"automatic_authorization\", TRUE);
    \$c->set(\"pkce\", FALSE);
    \$c->set(\"access_token_expiration\", 300);    // Auth-Code und Access-Token: 5 Minuten
    \$c->set(\"refresh_token_expiration\", 3600);  // ungenutzt: nur der Grant authorization_code ist aktiv
    \$c->set(\"user_id\", 1);
    \$c->set(\"redirect\", \"https://\" . getenv(\"MATRIX_HOST\") . \"/_synapse/client/oidc/callback\");
    \$c->set(\"grant_types\", [[\"value\" => \"authorization_code\"]]);
    \$c->save();
    echo \"consumer synapse: \" . \$c->id() . \"\n\";
  "
'
