#!/usr/bin/env bash
# Richtet die Usergroup-Liste ein (Modul dc_usergroups, idempotent, ADR-0031).
# Voraussetzung: Drupal installiert, `docker compose up -d` läuft, Theme dc_theme aktiv.
#   - Legt den Inhaltstyp "usergroup", die Rolle "usergroup_editor" und die Seite /usergroups an.
#   - Die Startdaten (data/usergroups.yml) werden nur bei der ersten Installation angelegt; danach pflegt
#     die Redaktion die Einträge in der Oberfläche (Inhalt > Inhalt hinzufügen > Usergroup).
set -euo pipefail
cd "$(dirname "$0")/.."
D="docker compose exec -T php vendor/bin/drush"
$D en dc_usergroups -y
$D cr
$D php:eval 'echo "Usergroups: ".\Drupal::entityQuery("node")->accessCheck(FALSE)->condition("type","usergroup")->count()->execute()."\n";'
echo "Usergroup-Liste an: /usergroups"
