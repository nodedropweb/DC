#!/usr/bin/env bash
# Verschlüsseltes Backup von Drupal- und Synapse-Daten (ADR-0066, docs/backup.md).
#   DC_BACKUP_PUBKEY=/etc/dc/backup-public.asc scripts/backup.sh
# Weitere Einstellungen: DC_BACKUP_DIR (Standard /var/backups/dc), DC_BACKUP_TAGE (Standard 14).
# Auf dem Server liegt nur der öffentliche Schlüssel; nichts wird unverschlüsselt geschrieben.
set -euo pipefail
cd "$(dirname "$0")/.."
umask 077

PUBKEY="${DC_BACKUP_PUBKEY:?DC_BACKUP_PUBKEY fehlt (Datei mit dem öffentlichen GPG-Schlüssel)}"
[ -s "$PUBKEY" ] || { echo "Schlüsseldatei $PUBKEY fehlt oder ist leer." >&2; exit 1; }
DIR="${DC_BACKUP_DIR:-/var/backups/dc}"
TAGE="${DC_BACKUP_TAGE:-14}"
[[ "$TAGE" =~ ^[1-9][0-9]*$ ]] || { echo "DC_BACKUP_TAGE muss eine Zahl ab 1 sein." >&2; exit 1; }
PROJEKT=dc
BUSYBOX="${BUSYBOX_IMAGE:-busybox:1.37}"

mkdir -p "$DIR"
exec 9>"$DIR/.lock"
flock -n 9 || { echo "Es läuft bereits ein Backup." >&2; exit 1; }

ZIEL="$DIR/dc-backup-$(date +%Y%m%d-%H%M%S)"
mkdir "$ZIEL.partial"
# Nach einem Abbruch keine halben Sicherungen liegen lassen.
trap 'if [ -d "$ZIEL.partial" ]; then find "$ZIEL.partial" -type f -delete; rmdir "$ZIEL.partial"; fi' EXIT
# Eigenes Verzeichnis für gpg, damit es auch ohne ~/.gnupg läuft (Zeitplan).
mkdir -p "$DIR/.gnupg"
verschluesseln() { gpg --homedir "$DIR/.gnupg" --batch --quiet --no-options --trust-model always --recipient-file "$PUBKEY" --encrypt --output "$ZIEL.partial/$1.gpg"; }
dc() { docker compose --profile matrix "$@"; }
volume() { docker run --rm --network none -v "${PROJEKT}_$1:/v:ro" "$BUSYBOX" sh -c "cd /v && tar czf - $2 ."; }

echo "Drupal-Datenbank …"
# Ohne Inhalte von Cache, Sitzungen und Protokollen: Sie enthalten IP-Adressen und sind entbehrlich.
dc exec -T drupal-db sh -c '
  export MYSQL_PWD="$(cat /run/secrets/drupal_db_password)"
  ohne=$(mariadb -udrupal -N drupal -e "SHOW TABLES" | grep -E "^(cache_.*|sessions|watchdog|flood|semaphore)$" | sed "s/^/--ignore-table-data=drupal./")
  exec mariadb-dump -udrupal --single-transaction --no-tablespaces $ohne drupal' | gzip | verschluesseln drupal.sql.gz

echo "Synapse-Datenbank …"
dc exec -T synapse-db pg_dump -U synapse -Fc --exclude-table-data=e2e_one_time_keys_json --exclude-table-data=user_ips synapse | verschluesseln synapse.dump

echo "Dateien …"
volume drupal_files "--exclude=php --exclude=css --exclude=js --exclude=styles" | verschluesseln drupal-files.tar.gz
volume drupal_private "" | verschluesseln drupal-private.tar.gz
volume synapse_data "" | verschluesseln synapse-data.tar.gz

echo "Geheimnisse …"
tar czf - secrets | verschluesseln secrets.tar.gz

(cd "$ZIEL.partial" && sha256sum ./*.gpg > SHA256SUMS)
mv "$ZIEL.partial" "$ZIEL"
echo "Fertig: $ZIEL ($(du -sh "$ZIEL" | cut -f1))"

# Alte und abgebrochene Sicherungen entfernen (nur die eigenen Dateien).
find "$DIR" -mindepth 2 -maxdepth 2 -path "$DIR/dc-backup-*" -type f -mtime +"$((TAGE - 1))" -delete
find "$DIR" -mindepth 1 -maxdepth 1 -type d -name 'dc-backup-*' -empty -delete
