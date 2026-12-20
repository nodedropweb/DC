#!/usr/bin/env bash
# Installiert das Theme dc_eu (Aussehen wie drupal.de, ADR-0059) und kopiert die Blockplatzierung von dc_theme.
# Aufruf: scripts/setup-theme-eu.sh            -> installieren und Blöcke kopieren
#         scripts/setup-theme-eu.sh --default  -> zusätzlich als Standard-Theme setzen
# Zurück zum bisherigen Theme: drush config:set system.theme default dc_theme -y
set -euo pipefail
D="docker exec -w /opt/drupal dc-php-1 vendor/bin/drush"
$D theme:install dc_eu -y
# Theme-Wahl im Menü "Design" (ADR-0072)
$D en dc_look -y
$D php:eval '
$s = \Drupal::entityTypeManager()->getStorage("block");
$n = 0;
foreach ($s->loadByProperties(["theme" => "dc_theme"]) as $b) {
  $old = $b->id();
  $id = str_starts_with($old, "dc_theme_") ? "dc_eu_" . substr($old, 9) : "dc_eu_" . $old;
  if ($s->load($id)) { continue; }
  $c = $b->createDuplicate();
  $c->set("id", $id);
  $c->set("theme", "dc_eu");
  $c->save();
  $n++;
}
echo "Blöcke kopiert: $n\n";
'
if [ "${1:-}" = "--default" ]; then $D config:set system.theme default dc_eu -y; fi
$D cr
