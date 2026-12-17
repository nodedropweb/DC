# Secrets

Jedes Secret ist eine Datei in diesem Ordner (nicht versioniert, siehe ADR-0005).
`./scripts/init-secrets.sh` erzeugt fehlende Dateien mit zufälligen Werten.

| Datei | Verwendet von |
|---|---|
| `drupal_db_password` | drupal-db, php |
| `drupal_hash_salt` | php |
| `redis_password` | redis, php |
| `synapse_db_password` | synapse-db, synapse |
| `synapse_registration_secret` | synapse |
| `synapse_macaroon_secret` | synapse |
| `synapse_form_secret` | synapse |
| `synapse_as_token` | synapse, php (Matrix-Bot für Benachrichtigungen) |
| `synapse_hs_token` | synapse (Application-Service-Registrierung) |
| `synapse_oidc_client_secret` | synapse, php (nur zum Anlegen des OIDC-Clients) |
