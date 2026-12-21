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
| `garage_rpc_secret` | garage (interne Verständigung, 64 Hexzeichen) |
| `garage_admin_token` | garage (Verwaltungsschnittstelle) |
| `s3_access_key`, `s3_secret_key` | php (Zugang zum Objektspeicher; leer = ausgeschaltet; füllt `scripts/setup-objektspeicher.sh`) |
| `telegram_bot_token` | php (Telegram-Hinweise; leer = aus) |
| `discord_webhook_url` | php (Discord-Ankündigungen; leer = aus) |
