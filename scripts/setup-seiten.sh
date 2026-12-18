#!/usr/bin/env bash
# Richtet die festen Seiten ein (Modul dc_pages, idempotent, ADR-0034).
# Voraussetzung: Drupal installiert, `docker compose up -d` läuft, Theme dc_theme aktiv.
#   - Legt den Inhaltstyp "static_page", die Rolle "page_editor" und sechs Seiten an:
#     /infos, /verhaltensregeln, /team, /kontakt, /datenschutz, /impressum (Fußzeile).
#   - Die Startinhalte (data/pages/*.html) enthalten markierte PLATZHALTER und einen Entwurfshinweis.
#     Sie werden nur bei der ersten Installation angelegt; danach pflegt die Seitenredaktion sie
#     in der Oberfläche (Inhalt > Inhalt hinzufügen > Infoseite).
#   - Vor dem Livegang: scripts/check-pflichtseiten.sh muss ohne offene Punkte durchlaufen.
set -euo pipefail
cd "$(dirname "$0")/.."
D="docker compose exec -T php vendor/bin/drush"
$D en dc_pages -y
$D cr
$D php:eval 'echo "Feste Seiten: ".\Drupal::entityQuery("node")->accessCheck(FALSE)->condition("type","static_page")->count()->execute()."\n";'
echo "Offene Punkte vor dem Livegang prüfen: ./scripts/check-pflichtseiten.sh"
