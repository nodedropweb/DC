#!/bin/sh
# Rendert homeserver.yaml aus Template + Secret-Dateien, startet dann Synapse.
set -eu
rd() { cat "/run/secrets/$1"; }
sed -e "s|__SERVER_NAME__|${MATRIX_SERVER_NAME}|g" \
    -e "s|__DB_PASSWORD__|$(rd synapse_db_password)|g" \
    -e "s|__REGISTRATION_SECRET__|$(rd synapse_registration_secret)|g" \
    -e "s|__MACAROON_SECRET__|$(rd synapse_macaroon_secret)|g" \
    -e "s|__FORM_SECRET__|$(rd synapse_form_secret)|g" \
    /homeserver.yaml.tpl > /data/homeserver.yaml
cat > /data/log.config <<LOG
version: 1
formatters: { plain: { format: "%(asctime)s %(levelname)s %(name)s: %(message)s" } }
handlers: { console: { class: logging.StreamHandler, formatter: plain } }
root: { level: WARNING, handlers: [console] }
disable_existing_loggers: false
LOG
exec /start.py
