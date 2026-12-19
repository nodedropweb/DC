#!/usr/bin/env bash
# Aktiviert Danse + Push Framework + Matrix-Kanal und das Ereignis "Neue Antworten" (ADR-0012).
# Voraussetzung: Drupal installiert, `docker compose --profile matrix up -d` läuft.
# Abos: dc_pf_matrix lässt Fragende und Antwortende ihrem Thread automatisch folgen (ADR-0022).
set -euo pipefail
cd "$(dirname "$0")/.."
docker compose exec -T php vendor/bin/drush en danse danse_content push_framework dc_pf_matrix dc_bell -y
docker compose exec -T php vendor/bin/drush php:eval '
  // Kommentartyp des Forums heißt "answer" (dc_forum); "comment" bleibt für andere Seiten.
  foreach (["answer", "comment"] as $bundle) {
    \Drupal::configFactory()->getEditable("danse.settings.content.comment.$bundle")
      ->set("events", ["create_event" => ["create" => 1]])->save();
  }
  \Drupal::service("cache_tags.invalidator")->invalidateTags(["danse.cache:content"]);
  echo "Danse: Kommentar-Ereignis aktiv\n";'
echo "Zustellung läuft über Cron (danse:notifications:create, pf:sources:collect, pf:queue:process)."
