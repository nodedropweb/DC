#!/usr/bin/env bash
# Aktiviert Telegram-Hinweise und Discord-Ankündigungen (ADR-0069).
# Vorher: ./scripts/init-secrets.sh, dann Token bzw. Webhook-Adresse in secrets/ eintragen.
set -euo pipefail
cd "$(dirname "$0")/.."
./scripts/setup-notifications.sh
docker compose exec -T php vendor/bin/drush en dc_messenger -y
