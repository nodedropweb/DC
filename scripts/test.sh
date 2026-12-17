#!/usr/bin/env bash
# Führt Unit- und Kernel-Tests der eigenen Module im php-Container aus.
#   ./scripts/test.sh            # alle
#   ./scripts/test.sh unit       # nur Unit
#   ./scripts/test.sh kernel     # nur Kernel
# Kernel-Tests laufen bewusst gegen eine eigene SQLite-Datei im Container (/tmp), NIE gegen die
# Drupal-Datenbank: Drupal-Kernel-Tests können fremde Tabellen löschen (siehe ADR-0013).
# Voraussetzung: `docker compose up -d` läuft, `composer install` (inkl. dev) ist erfolgt.
set -euo pipefail
cd "$(dirname "$0")/.."
suite="${1:-}"
docker compose exec -T -e SIMPLETEST_DB="sqlite://localhost//tmp/dc-kernel-test.sqlite" \
  php vendor/bin/phpunit -c phpunit.xml.dist ${suite:+--testsuite "$suite"} --testdox
