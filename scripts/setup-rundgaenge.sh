#!/usr/bin/env bash
# Geführte Rundgänge für Besucher und Administration, Modul Tour (ADR-0083).
set -euo pipefail
cd "$(dirname "$0")/.."
D="docker compose exec -T php vendor/bin/drush"
$D en dc_tours -y
$D cr
echo "Rundgänge bereit: ?tour an eine Adresse hängen oder den Knopf „Rundgang“ benutzen."
