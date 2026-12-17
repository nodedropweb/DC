#!/bin/sh
# Rendert homeserver.yaml aus Template + Secret-Dateien nach /run/synapse (nur Container-FS,
# nicht im persistenten Volume), setzt Rechte und startet Synapse.
set -eu
CONF=/run/synapse
mkdir -p "$CONF"
# Neustart-fest: Verzeichnis bleibt root-eigen, Dateien werden ersetzt statt überschrieben.
rm -f "$CONF/homeserver.yaml" "$CONF/log.config"
rd() { cat "/run/secrets/$1"; }
sed -e "s|__SERVER_NAME__|${MATRIX_SERVER_NAME}|g" \
    -e "s|__DB_PASSWORD__|$(rd synapse_db_password)|g" \
    -e "s|__REGISTRATION_SECRET__|$(rd synapse_registration_secret)|g" \
    -e "s|__MACAROON_SECRET__|$(rd synapse_macaroon_secret)|g" \
    -e "s|__FORM_SECRET__|$(rd synapse_form_secret)|g" \
    /homeserver.yaml.tpl > "$CONF/homeserver.yaml"
cat > "$CONF/log.config" <<LOG
version: 1
formatters: { plain: { format: "%(asctime)s %(levelname)s %(name)s: %(message)s" } }
handlers: { console: { class: logging.StreamHandler, formatter: plain } }
root: { level: WARNING, handlers: [console] }
disable_existing_loggers: false
LOG
chmod 600 "$CONF/homeserver.yaml"
chown 991:991 "$CONF/homeserver.yaml" "$CONF/log.config"
chown -R 991:991 /data
export SYNAPSE_CONFIG_PATH="$CONF/homeserver.yaml"
exec /start.py
