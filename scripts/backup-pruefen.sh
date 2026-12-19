#!/usr/bin/env bash
# Probiert eine Sicherung aus: Prüfsummen, Entschlüsseln und Einspielen in Wegwerf-Datenbanken.
# Die laufende Seite wird nicht angefasst. Braucht den privaten Schlüssel, also auf einem
# Rechner ausführen, der ihn haben darf (ADR-0066, docs/backup.md).
#   scripts/backup-pruefen.sh /var/backups/dc/dc-backup-JJJJMMTT-HHMMSS
set -euo pipefail
B="$(cd "${1:?Aufruf: scripts/backup-pruefen.sh <Sicherungsordner>}" && pwd)"
MY="dc-pruef-mariadb-$$"; PG="dc-pruef-postgres-$$"
trap 'docker rm -f "$MY" "$PG" >/dev/null 2>&1 || true' EXIT
auf() { gpg --batch --quiet --decrypt "$B/$1.gpg"; }
warte() { for _ in $(seq 1 60); do "$@" >/dev/null 2>&1 && return 0; sleep 2; done; echo "Zeitüberschreitung: $*" >&2; return 1; }

echo "Prüfsummen"; (cd "$B" && sha256sum --quiet -c SHA256SUMS)

echo "Drupal-Datenbank einspielen"
docker run -d --name "$MY" --network none --tmpfs /var/lib/mysql -e MARIADB_DATABASE=drupal -e MARIADB_ALLOW_EMPTY_ROOT_PASSWORD=1 "${MARIADB_IMAGE:-mariadb:11.4}" >/dev/null
warte docker exec "$MY" healthcheck.sh --connect --innodb_initialized
auf drupal.sql.gz | gunzip | docker exec -i "$MY" mariadb drupal
docker exec "$MY" mariadb -N drupal -e "SELECT 'Konten', COUNT(*) FROM users_field_data WHERE uid>0 UNION ALL SELECT 'Inhalte', COUNT(*) FROM node_field_data UNION ALL SELECT 'Antworten', COUNT(*) FROM comment_field_data"

echo "Synapse-Datenbank einspielen"
docker run -d --name "$PG" --network none --tmpfs /var/lib/postgresql/data -e POSTGRES_USER=synapse -e POSTGRES_HOST_AUTH_METHOD=trust -e "POSTGRES_INITDB_ARGS=--encoding=UTF-8 --lc-collate=C --lc-ctype=C" "${POSTGRES_IMAGE:-postgres:16-alpine}" >/dev/null
warte docker exec "$PG" pg_isready -h 127.0.0.1 -U synapse
auf synapse.dump | docker exec -i "$PG" pg_restore -U synapse -d synapse --no-owner --exit-on-error
docker exec "$PG" psql -U synapse -At -F ' ' -c "SELECT 'Matrix-Konten', COUNT(*) FROM users UNION ALL SELECT 'Matrix-Ereignisse', COUNT(*) FROM events"

echo "Archive lesen"
for a in drupal-files drupal-private synapse-data secrets; do
  n=$(auf "$a.tar.gz" | tar tzf - | grep -vc '/$' || true)
  echo "$a: $n Dateien"
done
auf synapse-data.tar.gz | tar tzf - | grep -q 'signing.key$' || { echo "Synapse-Signaturschlüssel fehlt!" >&2; exit 1; }
auf secrets.tar.gz | tar tzf - | grep -q 'secrets/drupal_hash_salt$' || { echo "Geheimnisse fehlen!" >&2; exit 1; }
echo "Sicherung ist lesbar."
