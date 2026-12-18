#!/usr/bin/env bash
# Richtet Mailversand (Modul smtp) sowie Registrierung und Passwort-Reset ein (idempotent, ADR-0028).
# Voraussetzung: Drupal installiert, `docker compose up -d` läuft.
#   Entwicklung: Standardwerte -> Mails landen in Mailpit (http://localhost:8025, nur mit compose.dev.yaml).
#   Produktion:  SMTP_HOST/SMTP_PORT/SMTP_PROTOCOL/MAIL_FROM setzen. Benutzername und Passwort gehören NICHT
#                in die Konfiguration, sondern als Secret in settings.php (offen, siehe ADR-0028).
#   REGISTER_MODE: visitors_admin_approval (Standard, Freigabe durch Admin) | visitors | admin_only.
#                  `visitors` erst öffnen, wenn ein Spam-Schutz vorhanden ist (Lückenliste, Punkt 5).
set -euo pipefail
cd "$(dirname "$0")/.."
source .env
SMTP_HOST="${SMTP_HOST:-mailpit}"
SMTP_PORT="${SMTP_PORT:-1025}"
SMTP_PROTOCOL="${SMTP_PROTOCOL:-standard}"     # standard | ssl | tls
SMTP_AUTOTLS="${SMTP_AUTOTLS:-false}"          # Mailpit spricht kein TLS; in Produktion true
MAIL_FROM="${MAIL_FROM:-noreply@${DRUPAL_HOST}}"
REGISTER_MODE="${REGISTER_MODE:-visitors_admin_approval}"
case "$REGISTER_MODE" in visitors|visitors_admin_approval|admin_only) ;; *) echo "REGISTER_MODE ungültig" >&2; exit 2;; esac
case "$SMTP_PROTOCOL" in standard|ssl|tls) ;; *) echo "SMTP_PROTOCOL ungültig" >&2; exit 2;; esac
case "$SMTP_AUTOTLS" in true|false) ;; *) echo "SMTP_AUTOTLS: true oder false" >&2; exit 2;; esac
[[ "$SMTP_PORT" =~ ^[0-9]+$ ]] || { echo "SMTP_PORT muss eine Zahl sein" >&2; exit 2; }
D="docker compose exec -T php vendor/bin/drush"
$D en smtp -y
$D config:set smtp.settings smtp_on true --input-format=yaml -y
$D config:set smtp.settings smtp_host "$SMTP_HOST" -y
$D config:set smtp.settings smtp_port "$SMTP_PORT" -y
$D config:set smtp.settings smtp_protocol "$SMTP_PROTOCOL" -y
$D config:set smtp.settings smtp_autotls "$SMTP_AUTOTLS" --input-format=yaml -y
$D config:set smtp.settings smtp_from "$MAIL_FROM" -y
$D config:set smtp.settings smtp_fromname "Drupal Center" -y
$D config:set system.mail interface.default SMTPMailSystem -y
$D config:set system.site mail "$MAIL_FROM" -y
# Registrierung: E-Mail-Adresse wird per Link bestätigt; Passwort setzen Nutzer selbst (Passwort-Reset über dieselbe Mail-Strecke).
$D config:set user.settings register "$REGISTER_MODE" -y
$D config:set user.settings verify_mail true --input-format=yaml -y
$D cr
echo "Mail: $SMTP_HOST:$SMTP_PORT ($SMTP_PROTOCOL), Absender $MAIL_FROM, Registrierung: $REGISTER_MODE"
