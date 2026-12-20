#!/usr/bin/env bash
# Aktiviert Forum, FAQ, Profil und das Theme dc_theme (ADR-0014/0015/0019).
# Inhaltstyp, Kategorien und Berechtigungen kommen aus dc_forum (Config + install-Hook).
# Voraussetzung: Drupal installiert, `docker compose up -d` läuft.
set -euo pipefail
cd "$(dirname "$0")/.."
D="docker compose exec -T php vendor/bin/drush"
$D en block dc_de dc_forum dc_faq dc_profile dc_highlight -y
$D theme:install dc_theme -y
$D config:set system.theme default dc_theme -y
# Datenschutz: Das Update-Modul und der Sicherheitshinweis-Feed des Kerns fragen updates.drupal.org an. Beide aus.
# Sicherheitsupdates prüft stattdessen `composer audit` (siehe README).
$D pmu update sdc -y || true   # sdc ist in Drupal 11.5 Teil des Kerns (Modul obsolet)
$D config:set system.advisories enabled 0 -y   # Sicherheits-Feed (psa.json) von updates.drupal.org
# Verwaltungsoberfläche im Core-Theme Default Admin, Frontend bleibt dc_theme.
$D theme:install default_admin -y
$D config:set system.theme admin default_admin -y
$D cr
