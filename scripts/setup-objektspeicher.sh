#!/usr/bin/env bash
# Objektspeicher für Forenbilder einrichten (ADR-0081): Garage starten, Bucket und Zugangsschlüssel anlegen,
# s3fs in Drupal einstellen. Mehrfach ausführbar. Statt Garage geht jeder S3-Anbieter: die Schlüssel in
# secrets/s3_access_key und secrets/s3_secret_key sowie Adresse und Bucket in der Konfiguration von s3fs setzen.
set -euo pipefail
cd "$(dirname "$0")/.."
BUCKET="${UPLOADS_BUCKET:-forum-bilder}"
GROESSE="${UPLOADS_SPEICHER:-20G}"          # reservierter Platz des Knotens
LIMIT="${UPLOADS_LIMIT:-20GiB}"             # Höchstgröße des Buckets
HOST="$(grep -E '^DRUPAL_HOST=' .env 2>/dev/null | cut -d= -f2- || true)"
HOST="${DRUPAL_HOST:-${HOST:-drupal.localhost}}"
PORT="${UPLOADS_PORT:-}"                    # nur nötig, wenn die Seite nicht auf 443 läuft (zum Beispiel 8443 im Test)
G="docker compose --profile objects exec -T garage /garage"
D="docker compose exec -T php vendor/bin/drush"

./scripts/init-secrets.sh
docker compose --profile objects up -d garage
for i in $(seq 1 30); do $G status >/dev/null 2>&1 && break; sleep 2; done

# Knoten in den Plan aufnehmen (einmalig)
if ! $G layout show 2>/dev/null | grep -q "dc "; then
  ID="$($G node id -q 2>/dev/null | cut -d@ -f1)"
  $G layout assign -z dc -c "$GROESSE" "$ID"
  $G layout apply --version 1
fi

$G bucket info "$BUCKET" >/dev/null 2>&1 || $G bucket create "$BUCKET"
$G bucket website --allow "$BUCKET"
$G bucket set-quotas "$BUCKET" --max-size "$LIMIT"

# Zugangsschlüssel (nur wenn noch keiner eingetragen ist)
if [ ! -s secrets/s3_access_key ]; then
  OUT="$($G key create drupal-forum)"
  (umask 022
   printf '%s' "$(echo "$OUT" | awk '/Key ID:/ {print $NF}')" > secrets/s3_access_key
   printf '%s' "$(echo "$OUT" | awk '/Secret key:/ {print $NF}')" > secrets/s3_secret_key)
  echo "Schlüssel erzeugt: secrets/s3_access_key, secrets/s3_secret_key"
fi
$G bucket allow --read --write --owner "$BUCKET" --key drupal-forum >/dev/null

# php und cron müssen die neuen Geheimnisse sehen
docker compose up -d php cron

$D en s3fs -y
$D config:set s3fs.settings bucket "$BUCKET" -y
$D config:set s3fs.settings region garage -y
$D config:set s3fs.settings use_customhost 1 -y
# Die Adresse trägt das Protokoll: Der Zugriff von php auf Garage läuft im internen Netz ohne TLS.
$D config:set s3fs.settings hostname 'http://garage:3900' -y
$D config:set s3fs.settings use_path_style_endpoint 1 -y
# Auslieferung über den Proxy unter /<Bucket>/ (siehe Caddyfile), nicht direkt aus dem Objektspeicher
$D config:set s3fs.settings use_cname 1 -y
$D config:set s3fs.settings domain "${HOST}${PORT:+:$PORT}" -y
$D config:set s3fs.settings domain_root none -y
# Die Bild-Adressen übernehmen https, wenn die Seite per https aufgerufen wird.
# Dateien, die kein Beitrag mehr benutzt, werden vorläufig und von Cron gelöscht (sonst bleiben Bilder gelöschter Beiträge öffentlich liegen)
$D config:set file.settings make_unused_managed_files_temporary 1 -y
# Bildstile erzeugt Drupal beim ersten Abruf; der Browser darf die Weiterleitung einen Tag merken
$D config:set s3fs.settings redirect_styles_ttl 86400 -y
# Bild-Upload im Editor des Forums (Fragen und Antworten) auf den Objektspeicher legen
docker compose exec -T php sh -c 'cat > /tmp/objektspeicher-forum.php' < scripts/objektspeicher-forum.php
$D php:script /tmp/objektspeicher-forum.php
$D cr
echo "Objektspeicher bereit: Bucket $BUCKET, Bilder unter https://${HOST}${PORT:+:$PORT}/$BUCKET/"
