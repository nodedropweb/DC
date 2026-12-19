#!/usr/bin/env bash
# Löscht die Matrix-Konten gelöschter Drupal-Konten (Warteschlange dc_matrix_leave, ADR-0067).
# Auf dem Server alle paar Minuten ausführen, z. B. in /etc/cron.d/dc-matrix-austritt:
#   */5 * * * * root cd /opt/dc && scripts/matrix-austritt.sh >>/var/log/dc-matrix-austritt.log 2>&1
set -euo pipefail
cd "$(dirname "$0")/.."
exec 9>"${TMPDIR:-/tmp}/dc-matrix-austritt.lock"
flock -n 9 || exit 0
dr() { docker compose exec -T php vendor/bin/drush php:eval "$1" </dev/null; }
fehler=0
while true; do
  # Ein Auftrag bleibt eine Stunde reserviert; schlägt er fehl, kommt er danach wieder.
  zeile=$(dr '$i = \Drupal::queue("dc_matrix_leave")->claimItem(3600); if ($i) { echo $i->item_id, " ", (int) $i->data["uid"], " ", $i->data["room"] ?: "-"; }' | tr -d '\r')
  [ -n "$zeile" ] || break
  read -r nr uid raum <<<"$zeile"
  if scripts/matrix-delete-user.sh "$uid" "$raum" </dev/null; then
    dr "\\Drupal::queue('dc_matrix_leave')->deleteItem((object) ['item_id' => $((nr))]);"
  else
    echo "Matrix-Löschung für Konto $uid fehlgeschlagen, neuer Versuch später." >&2
    fehler=1
  fi
done
exit $fehler
