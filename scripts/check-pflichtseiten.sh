#!/usr/bin/env bash
# Prüft vor dem Livegang, ob Impressum und Datenschutz vollständig sind (ADR-0034).
# Meldet fehlende oder unveröffentlichte Pflichtseiten sowie Seiten mit Platzhalter oder Entwurfshinweis.
# Beendet sich mit Fehlercode 1, solange etwas offen ist.
set -euo pipefail
cd "$(dirname "$0")/.."
D="docker compose exec -T php vendor/bin/drush"
$D php:eval 'foreach (\Drupal::service("dc_pages.open_items")->all() as $i) { echo $i["title"].": ".$i["reason"]."\n"; }' | tr -d '\r' > /tmp/dc-offene-seiten.txt
if [ -s /tmp/dc-offene-seiten.txt ]; then
  echo "Offen vor dem Livegang:"
  sed 's/^/  - /' /tmp/dc-offene-seiten.txt
  exit 1
fi
echo "Feste Seiten vollständig."
