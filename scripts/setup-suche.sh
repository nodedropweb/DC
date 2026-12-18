#!/usr/bin/env bash
# Richtet die Volltextsuche ein (Modul dc_search: Search API mit Datenbank-Backend, idempotent, ADR-0030).
# Voraussetzung: Drupal installiert, `docker compose up -d` läuft, `composer install` hat drupal/search_api geholt.
#   - Index in der eigenen Datenbank, kein externer Suchdienst (Solr wäre später als Backend austauschbar).
#   - Das Kernmodul "search" ist seit Drupal 11.4 veraltet und wird hier bewusst NICHT genutzt.
#   - Suchbegriffe werden nirgends protokolliert (Search API schreibt kein Suchlog; Abfrage per GET /suche?keys=...).
#   - Suchen darf jeder mit "access content"; die Kopfzeile des Themes zeigt die Suchleiste, sobald /suche existiert.
set -euo pipefail
cd "$(dirname "$0")/.."
D="docker compose exec -T php vendor/bin/drush"
$D en dc_search -y
$D search-api:rebuild-tracker dc_content
$D search-api:index dc_content
$D cr
$D search-api:status dc_content
echo "Suche an: /suche (Search API, Datenbank-Backend)."
