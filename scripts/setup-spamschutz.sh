#!/usr/bin/env bash
# Richtet Spam-Schutz (Honeypot) und die Rolle "Moderation" ein (idempotent, ADR-0029).
# Voraussetzung: Drupal installiert, `docker compose up -d` läuft.
#   Honeypot: verstecktes Feld + Mindestzeit je Formular, ohne Fremdserver, ohne Cookies, ohne Tracking.
#   Blockierte Versuche werden bewusst NICHT protokolliert (kein IP-Eintrag im Log, ADR-0023).
set -euo pipefail
cd "$(dirname "$0")/.."
D="docker compose exec -T php vendor/bin/drush"
$D en honeypot -y
$D config:set honeypot.settings protect_all_forms true --input-format=yaml -y
$D config:set honeypot.settings log false --input-format=yaml -y
$D config:set honeypot.settings time_limit 5 -y
$D config:set honeypot.settings form_settings.user_register_form true --input-format=yaml -y
$D config:set honeypot.settings form_settings.user_pass true --input-format=yaml -y

# Rolle "Moderation": Beiträge und Kommentare bearbeiten/löschen, Kommentare freigeben. Bewusst ohne
# "administer users" (keine Rechtevergabe), ohne E-Mail-Adressen der Nutzer und ohne Konfigurationszugriff.
if ! $D role:list --format=csv | grep -q '^moderator,'; then
  $D role:create moderator "Moderation"
fi
$D role:perm:add moderator "access content overview,administer comments,edit any question content,delete any question content,view own unpublished content,view the administration theme" -y
$D cr
echo "Spam-Schutz an (Honeypot, Mindestzeit 5 s), Rolle 'moderator' angelegt."
