#!/bin/sh
# Ersetzt die Platzhalter der Element-Konfiguration (ADR-0064); läuft als Teil des Image-Starts.
set -eu
sed -e "s|__MATRIX_HOST__|${MATRIX_HOST}|g" -e "s|__SERVER_NAME__|${MATRIX_SERVER_NAME}|g" \
  /config.json.tpl > /tmp/element-web-config/config.json
