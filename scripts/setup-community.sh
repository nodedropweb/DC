#!/usr/bin/env bash
# Aktiviert Forum, FAQ, Profil und das Theme dc_theme (ADR-0014/0015/0019).
# Inhaltstyp, Kategorien und Berechtigungen kommen aus dc_forum (Config + install-Hook).
# Voraussetzung: Drupal installiert, `docker compose up -d` läuft.
set -euo pipefail
cd "$(dirname "$0")/.."
D="docker compose exec -T php vendor/bin/drush"
$D en block dc_de dc_forum dc_faq dc_profile -y
$D theme:install dc_theme -y
$D config:set system.theme default dc_theme -y
$D cr
