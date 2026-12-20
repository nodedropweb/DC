#!/usr/bin/env bash
# Update ohne Ausfall (Blau-Grün, ADR-0038).
#
# Die laufende Version ("aktiver Slot") bleibt live. Das neue Release wird in Ruhe gebaut, im anderen Slot
# gestartet, migriert und geprüft; erst dann schaltet der Reverse-Proxy sanft um (Caddy-Reload, keine
# abgebrochenen Anfragen). Danach wird der alte Slot beendet; sein Release bleibt für ein Zurückrollen erhalten.
#
#   scripts/deploy.sh                  neues Release bauen, prüfen, umschalten
#   scripts/deploy.sh --maintenance    wie oben, aber mit kurzem Wartungsmodus rund um updatedb
#                                      (nur für Datenbank-Änderungen, die die alte Version brechen)
#   scripts/deploy.sh --build-only     nur Images bauen (jederzeit gefahrlos, die Seite merkt nichts)
#   scripts/deploy.sh --rollback       zum vorherigen Release zurückschalten
#   scripts/deploy.sh --status         aktiven Slot und Release anzeigen
set -Eeuo pipefail

cd "$(dirname "$0")/.."
./scripts/init-secrets.sh   # legt neu hinzugekommene Secret-Dateien an, überschreibt nichts
STATE=deploy
mkdir -p "$STATE/caddy" "$STATE/backups"
MODE=deploy; MAINT=0
for a in "$@"; do
  case "$a" in
    --maintenance) MAINT=1 ;;
    --build-only) MODE=build ;;
    --rollback) MODE=rollback ;;
    --status) MODE=status ;;
    -h|--help) sed -n 2,14p "$0"; exit 0 ;;
    *) echo "Unbekannte Option: $a" >&2; exit 2 ;;
  esac
done

# .env laden (Hostnamen), ohne es zu verändern
set -a; [ -f .env ] && . ./.env; set +a
BASE="${COMPOSE_PROJECT_NAME:-dc}"
export DC_BASE="$BASE"
export DC_UPSTREAM_DIR="./$STATE/caddy"   # Proxy liest sein Ziel aus diesem Verzeichnis (ADR-0038)
: "${DRUPAL_HOST:?DRUPAL_HOST fehlt (.env)}"

root()  { env -u COMPOSE_FILE -u COMPOSE_PROFILES docker compose -p "$BASE" -f compose.yaml "$@"; }
sc()    { # sc <slot> <release> <compose args...>
  local s="$1" r="$2"; shift 2
  env -u COMPOSE_FILE -u COMPOSE_PROFILES DC_BASE="$BASE" SLOT="$s" RELEASE="$r" \
    docker compose -p "dc-$s" -f compose/slot.yaml --project-directory . "$@"
}
bootstrap_proxy() { # einmalig: Proxy auf das austauschbare Ziel umstellen (kurzer Neustart, nur beim ersten Deploy)
  if [ ! -f "$STATE/caddy/active.caddy" ]; then
    if root ps --status running --services 2>/dev/null | grep -qx web; then echo 'reverse_proxy web:80' > "$STATE/caddy/active.caddy"
    else printf 'respond "Die Seite wird eingerichtet." 503\n' > "$STATE/caddy/active.caddy"; fi
  fi
  root up -d proxy >/dev/null
}
log()   { printf '\n== %s\n' "$*"; }
active_slot()    { cat "$STATE/active" 2>/dev/null | cut -d' ' -f1; }
active_release() { cat "$STATE/active" 2>/dev/null | cut -d' ' -f2; }
other()          { [ "$1" = blue ] && echo green || echo blue; }

if [ "$MODE" = status ]; then
  echo "aktiv: $(cat "$STATE/active" 2>/dev/null || echo 'noch kein Slot (erster Deploy steht aus)')"
  echo "vorher: $(cat "$STATE/previous" 2>/dev/null || echo '-')"
  exit 0
fi

switch_to() { # switch_to <slot> : Proxy sanft umstellen
  local s="$1"
  printf '# automatisch von scripts/deploy.sh geschrieben (ADR-0038)\nreverse_proxy web-%s:80 {\n  lb_try_duration 10s\n  health_uri /health\n  health_interval 5s\n}\n' "$s" > "$STATE/caddy/active.caddy"
  root exec -T proxy caddy reload --config /etc/caddy/Caddyfile >/dev/null
}

smoke() { # smoke <slot> <release> : echte Seiten über den neuen Slot abrufen
  local s="$1" r="$2" ok=1 p code
  for p in / /fragen /faq /usergroups /user/login; do
    code=$(sc "$s" "$r" exec -T app-web wget -q -S -O /dev/null --header "Host: $DRUPAL_HOST" --header "X-Forwarded-Proto: https" "http://127.0.0.1$p" 2>&1 | awk '/HTTP\//{c=$2} END{print c}')
    echo "   $p -> ${code:-keine Antwort}"
    case "$code" in 200|301|302|303) ;; *) ok=0 ;; esac
  done
  [ "$ok" = 1 ]
}

if [ "$MODE" = rollback ]; then
  prev="$(cat "$STATE/previous" 2>/dev/null || true)"
  [ -n "$prev" ] || { echo "Kein vorheriges Release gemerkt." >&2; exit 1; }
  ps="${prev%% *}"; pr="${prev##* }"; cs="$(active_slot)"; cr="$(active_release)"
  log "Rollback auf $ps ($pr)"
  bootstrap_proxy
  sc "$ps" "$pr" up -d --wait
  smoke "$ps" "$pr" || { echo "Vorheriges Release antwortet nicht richtig, Abbruch." >&2; exit 1; }
  switch_to "$ps"
  echo "$ps $pr" > "$STATE/active"; echo "$cs $cr" > "$STATE/previous"
  sleep 20; sc "$cs" "$cr" down >/dev/null 2>&1 || true
  echo "Zurückgeschaltet. Die Datenbank wurde NICHT zurückgesetzt (Sicherungen: $STATE/backups)."
  exit 0
fi

# ---- Release bauen (die Live-Seite wird dabei nicht angefasst) -------------------------------------------
if git rev-parse --git-dir >/dev/null 2>&1; then
  RELEASE="$(git rev-parse --short=9 HEAD)"
  if [ -n "$(git status --porcelain)" ]; then RELEASE="$RELEASE-$(date +%H%M%S)"; echo "Hinweis: uncommittete Änderungen, Release $RELEASE"; fi
else
  RELEASE="$(date +%Y%m%d%H%M%S)"
fi
log "Release $RELEASE bauen"
root build php >/dev/null            # Basis-Image (PHP, phpredis, php.ini)
docker build -q -f docker/drupal/Dockerfile.release --build-arg BASE_IMAGE=dc-php:latest -t "dc-php-release:$RELEASE" .
docker build -q -f docker/nginx/Dockerfile.release --build-arg APP_IMAGE="dc-php-release:$RELEASE" -t "dc-web-release:$RELEASE" .
[ "$MODE" = build ] && { echo "Images gebaut: $RELEASE"; exit 0; }

CUR="$(active_slot || true)"; CURREL="$(active_release || true)"
TARGET=blue; [ -n "$CUR" ] && TARGET="$(other "$CUR")"
if [ "$CURREL" = "$RELEASE" ] && [ -n "$CUR" ]; then echo "Release $RELEASE läuft bereits ($CUR)."; exit 0; fi

# ---- Datenbank sichern, dann neuen Slot starten und migrieren ------------------------------------------------
log "Datenbank sichern"
BK="$STATE/backups/drupal-$(date +%Y%m%d-%H%M%S)-vor-$RELEASE.sql.gz"
root exec -T drupal-db sh -c 'mariadb-dump -u drupal -p"$(cat /run/secrets/drupal_db_password)" --single-transaction --no-tablespaces drupal' | gzip > "$BK"
echo "   $BK ($(du -h "$BK" | cut -f1))"

bootstrap_proxy
log "Neuen Slot $TARGET starten"
sc "$TARGET" "$RELEASE" up -d --wait
DR() { sc "$TARGET" "$RELEASE" exec -T app-php vendor/bin/drush "$@"; }

cleanup_target() { echo "Abbruch: neuer Slot wird beendet, die alte Version bleibt live." >&2; sc "$TARGET" "$RELEASE" down >/dev/null 2>&1 || true; [ "$MAINT" = 1 ] && [ -n "$CUR" ] && sc "$CUR" "$CURREL" exec -T app-php vendor/bin/drush state:set system.maintenance_mode 0 --input-format=integer >/dev/null 2>&1 || true; }
trap cleanup_target ERR

log "Datenbank-Updates"
if [ "$MAINT" = 1 ]; then DR state:set system.maintenance_mode 1 --input-format=integer; fi
DR updatedb --no-cache-clear -y
if ls drupal/config/sync/*.yml >/dev/null 2>&1; then DR config:import -y; else echo "   (kein Konfigurationsexport vorhanden, config:import übersprungen)"; fi
DR cache:rebuild

log "Prüfung des neuen Slots"
smoke "$TARGET" "$RELEASE"

# ---- Umschalten -------------------------------------------------------------------------------------------
log "Umschalten auf $TARGET"
switch_to "$TARGET"
trap - ERR
[ -n "$CUR" ] && echo "$CUR $CURREL" > "$STATE/previous"
echo "$TARGET $RELEASE" > "$STATE/active"
if [ "$MAINT" = 1 ]; then DR state:set system.maintenance_mode 0 --input-format=integer; fi

if [ -n "$CUR" ]; then
  log "Alten Slot $CUR auslaufen lassen"
  sleep 20
  sc "$CUR" "$CURREL" down >/dev/null 2>&1 || true
fi
log "Fertig: Release $RELEASE läuft im Slot $TARGET (zurück mit: scripts/deploy.sh --rollback)"
