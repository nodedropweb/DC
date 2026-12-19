#!/bin/sh
# Rendert homeserver.yaml aus Template + Secret-Dateien nach /run/synapse (nur Container-FS,
# nicht im persistenten Volume), setzt Rechte und startet Synapse.
set -eu
CONF=/run/synapse
mkdir -p "$CONF"
# Neustart-fest: Verzeichnis bleibt root-eigen, Dateien werden ersetzt statt überschrieben.
rm -f "$CONF/homeserver.yaml" "$CONF/log.config" "$CONF/dev-ca.crt"
rd() { cat "/run/secrets/$1"; }
sed -e "s|__SERVER_NAME__|${MATRIX_SERVER_NAME}|g" \
    -e "s|__DB_PASSWORD__|$(rd synapse_db_password)|g" \
    -e "s|__REGISTRATION_SECRET__|$(rd synapse_registration_secret)|g" \
    -e "s|__MACAROON_SECRET__|$(rd synapse_macaroon_secret)|g" \
    -e "s|__FORM_SECRET__|$(rd synapse_form_secret)|g" \
    -e "s|__OIDC_SECRET__|$(rd synapse_oidc_client_secret)|g" \
    -e "s|__MATRIX_HOST__|${MATRIX_HOST}|g" \
    -e "s|__DRUPAL_HOST__|${DRUPAL_HOST}|g" \
    -e "s|__CHAT_HOST__|${CHAT_HOST}|g" \
    /homeserver.yaml.tpl > "$CONF/homeserver.yaml"
SERVER_RE=$(printf '%s' "$MATRIX_SERVER_NAME" | sed 's/\./\\./g')
rm -f "$CONF/appservice-dcbot.yaml"
sed -e "s|__AS_TOKEN__|$(rd synapse_as_token)|g" -e "s|__HS_TOKEN__|$(rd synapse_hs_token)|g" \
    -e "s|__SERVER_NAME_RE__|${SERVER_RE}|g" /appservice-dcbot.yaml.tpl > "$CONF/appservice-dcbot.yaml"
chmod 600 "$CONF/appservice-dcbot.yaml"
cat > "$CONF/log.config" <<LOG
version: 1
formatters: { plain: { format: "%(asctime)s %(levelname)s %(name)s: %(message)s" } }
handlers: { console: { class: logging.StreamHandler, formatter: plain } }
root: { level: WARNING, handlers: [console] }
disable_existing_loggers: false
LOG
# Datenschutz: Die Standard-Seitenvorlage (SSO-Bestätigung u. a.) lädt Logos von matrix.org, riot.im und
# static.element.io – der Browser der Nutzer würde diese Fremdserver kontaktieren. Logo-Zeilen entfernen.
TPL=$(python3 -c 'import os, synapse; print(os.path.join(os.path.dirname(synapse.__file__), "res", "templates"))')
rm -rf "$CONF/templates"; mkdir -p "$CONF/templates"
sed '/<img src="https:\/\//d' "$TPL/_base.html" > "$CONF/templates/_base.html"
chmod 600 "$CONF/homeserver.yaml"
# Vorlagen bleiben root-eigen (lesbar für UID 991): Mit cap_drop ALL fehlt CAP_DAC_OVERRIDE, root könnte
# sonst beim Neustart desselben Containers (stop/start) die 991-eigenen Dateien nicht mehr ersetzen.
chmod 755 "$CONF/templates"
chmod 644 "$CONF/templates/_base.html"
chown 991:991 "$CONF/homeserver.yaml" "$CONF/log.config" "$CONF/appservice-dcbot.yaml"
chown -R 991:991 /data
# Nur Entwicklung (compose.dev.yaml): lokale Caddy-CA lesbar für UID 991 bereitstellen.
if [ -n "${DEV_CA_FILE:-}" ] && [ -f "$DEV_CA_FILE" ]; then
  rm -f "$CONF/dev-ca.crt"; cp "$DEV_CA_FILE" "$CONF/dev-ca.crt"; chown 991:991 "$CONF/dev-ca.crt"
  export SSL_CERT_FILE="$CONF/dev-ca.crt"
fi
export SYNAPSE_CONFIG_PATH="$CONF/homeserver.yaml"
exec /start.py
