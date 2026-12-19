#!/usr/bin/env bash
# Neuigkeiten, aktuelle Versionen und Sicherheitsmeldungen (ADR-0062).
set -euo pipefail
cd "$(dirname "$0")/.."
docker compose exec -T php vendor/bin/drush en dc_news -y
docker compose exec -T php vendor/bin/drush php:eval '\Drupal::service("dc_news.feeds")->refresh();'
