#!/usr/bin/env bash
# Externe Videos und Bilder in Fragen und Kommentaren, Laden erst nach Klick (ADR-0065).
set -euo pipefail
cd "$(dirname "$0")/.."
docker compose exec -T php vendor/bin/drush en dc_media -y
