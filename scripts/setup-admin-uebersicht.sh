#!/usr/bin/env bash
# Einheitlicher Einstieg in die Verwaltung unter "Drupal Center" (/admin/dc, ADR-0084).
set -euo pipefail
cd "$(dirname "$0")/.."
D="docker compose exec -T php vendor/bin/drush"
$D en dc_admin -y
$D cr
echo "Verwaltung bereit: /admin/dc"
