#!/usr/bin/env bash
# Aktiviert Danse + Push Framework + Matrix-Kanal und das Ereignis "Neue Antworten" (ADR-0012).
# Voraussetzung: Drupal installiert, `docker compose --profile matrix up -d` läuft.
# Hinweis: Pro Inhaltstyp muss "allow_entity_subscription" für das Thema comment gesetzt werden
# (Schritt 4: Inhaltstyp "Frage"); die Kommentar-Seite unten gilt für alle Kommentare.
set -euo pipefail
cd "$(dirname "$0")/.."
docker compose exec -T php vendor/bin/drush en danse danse_content push_framework dc_pf_matrix -y
docker compose exec -T php vendor/bin/drush php:eval '
  \Drupal::configFactory()->getEditable("danse.settings.content.comment.comment")
    ->set("events", ["create_event" => ["create" => 1]])->save();
  \Drupal::service("cache_tags.invalidator")->invalidateTags(["danse.cache:content"]);
  echo "Danse: Kommentar-Ereignis aktiv\n";'
echo "Zustellung läuft über Cron (danse:notifications:create, pf:sources:collect, pf:queue:process)."
