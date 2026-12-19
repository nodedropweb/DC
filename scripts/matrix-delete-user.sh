#!/usr/bin/env bash
# Löscht das Matrix-Konto zu einem Drupal-Konto samt Benachrichtigungsraum (Löschkonzept, ADR-0024).
# Vorher ausführen, bevor das Drupal-Konto gelöscht wird: Die Raum-ID steht in den Nutzerdaten des Kontos.
#   ./scripts/matrix-delete-user.sh <drupal-uid> [raum-id|-]
# Die Raum-ID wird nur nachgeschlagen, wenn sie nicht übergeben wird (nach der Kontolöschung, ADR-0067).
# Ablauf: temporärer Admin per Shared-Secret-Registrierung (nur innerhalb des Containers, die Admin-API ist von außen gesperrt)
#         -> Raum samt Nachrichten entfernen -> Konto deaktivieren und löschen ("erase") -> temporären Admin deaktivieren.
set -euo pipefail
cd "$(dirname "$0")/.."
UID_="${1:?Drupal-UID angeben}"
[[ "$UID_" =~ ^[0-9]+$ ]] || { echo "UID muss eine Zahl sein" >&2; exit 2; }
source .env
ROOM="${2:-}"
if [ -z "$ROOM" ]; then
  ROOM=$(docker compose exec -T php vendor/bin/drush php:eval "echo (string) \\Drupal::service('user.data')->get('dc_pf_matrix', $UID_, 'room_id');" | tail -n1 | tr -d '\r')
fi
[ "$ROOM" != "-" ] || ROOM=""
docker compose exec -T -e MATRIX_USER="@u${UID_}:${MATRIX_SERVER_NAME}" -e MATRIX_ROOM="$ROOM" synapse python3 - <<'PY'
import urllib.parse, urllib.error, hashlib, hmac, json, os, secrets, sys, urllib.request
BASE = "http://localhost:8008"
def call(method, path, body=None, token=None):
    req = urllib.request.Request(BASE + path, method=method, data=json.dumps(body).encode() if body is not None else None,
                                 headers={"Content-Type": "application/json", **({"Authorization": "Bearer " + token} if token else {})})
    try:
        with urllib.request.urlopen(req, timeout=60) as r:
            return json.load(r)
    except urllib.error.HTTPError as e:
        return {"error": e.code, "body": e.read().decode()[:200]}
secret = open("/run/secrets/synapse_registration_secret").read().strip()
nonce = call("GET", "/_synapse/admin/v1/register")["nonce"]
name, pw = "tmpadmin" + secrets.token_hex(4), secrets.token_urlsafe(24)
mac = hmac.new(secret.encode(), nonce.encode() + b"\x00" + name.encode() + b"\x00" + pw.encode() + b"\x00admin", hashlib.sha1).hexdigest()
reg = call("POST", "/_synapse/admin/v1/register", {"nonce": nonce, "username": name, "password": pw, "admin": True, "mac": mac})
token, admin_id = reg["access_token"], reg["user_id"]
def pruefe(r):
    # 404: schon weg. Alles andere ist ein Fehler, damit der Auftrag erhalten bleibt.
    if r.get("error") not in (None, 404):
        sys.exit("Fehler: %s" % r)
try:
    user, room = os.environ["MATRIX_USER"], os.environ.get("MATRIX_ROOM", "")
    if room:
        r = call("DELETE", "/_synapse/admin/v2/rooms/" + urllib.parse.quote(room, safe=""), {"purge": True}, token)
        pruefe(r)
        print("Raum entfernt:", r.get("delete_id", r))
    else:
        print("Kein Benachrichtigungsraum gespeichert.")
    # Ohne Matrix-Konto aufhören: Das PUT unten würde sonst eines anlegen.
    r = call("GET", "/_synapse/admin/v2/users/" + urllib.parse.quote(user, safe=""), token=token)
    pruefe(r)
    if r.get("error") == 404:
        print("Kein Matrix-Konto:", user)
    else:
        # Verknüpfung Drupal-UID <-> Matrix-ID aufheben (bliebe sonst nach der Deaktivierung stehen)
        r = call("PUT", "/_synapse/admin/v2/users/" + urllib.parse.quote(user, safe=""), {"external_ids": []}, token)
        pruefe(r)
        print("Externe Verknüpfung entfernt:", r.get("external_ids", r))
        r = call("POST", "/_synapse/admin/v1/deactivate/" + urllib.parse.quote(user, safe=""), {"erase": True}, token)
        pruefe(r)
        print("Konto deaktiviert und gelöscht:", user, r)
finally:
    call("POST", "/_synapse/admin/v1/deactivate/" + urllib.parse.quote(admin_id, safe=""), {"erase": True}, token)
    print("Temporärer Admin entfernt.")
PY
