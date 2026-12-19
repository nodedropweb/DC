# Privacy-by-Design-Defaults (ADR-0006). Platzhalter werden von render-config.sh ersetzt.
server_name: "__SERVER_NAME__"
public_baseurl: "https://__MATRIX_HOST__/"
pid_file: /data/homeserver.pid
listeners:
  - port: 8008
    type: http
    tls: false
    bind_addresses: ["0.0.0.0"]
    x_forwarded: true
    resources: [{ names: [client] }]   # Föderation bewusst NICHT aktiv
database:
  name: psycopg2
  args: { user: synapse, password: "__DB_PASSWORD__", database: synapse, host: synapse-db, cp_min: 5, cp_max: 10 }
log_config: "/run/synapse/log.config"
media_store_path: /data/media_store
signing_key_path: /data/signing.key
registration_shared_secret: "__REGISTRATION_SECRET__"
macaroon_secret_key: "__MACAROON_SECRET__"
form_secret: "__FORM_SECRET__"
report_stats: false
enable_registration: false
presence: { enabled: false }
federation_domain_whitelist: []          # Föderation aus, bis explizit entschieden
user_directory: { enabled: true, search_all_users: false }
allow_public_rooms_over_federation: false
retention:
  enabled: true
  default_policy: { min_lifetime: 1d, max_lifetime: 365d }
forget_rooms_on_leave: true
redaction_retention_period: 7d
user_ips_max_age: 28d
templates:
  custom_template_directory: /run/synapse/templates   # ohne externe Logos (ADR-0024)
trusted_key_servers: []
suppress_key_server_warning: true

# --- SSO: Drupal ist der einzige Identity-Provider (ADR-0010) ---
password_config: { enabled: false }       # keine lokalen Passwörter
oidc_providers:
  - idp_id: drupal
    idp_name: "Drupal Center"
    discover: false                       # simple_oauth bietet kein .well-known
    issuer: "https://__DRUPAL_HOST__/"    # Drupal bildet iss immer als https://<Host>/
    client_id: "synapse"
    client_secret: "__OIDC_SECRET__"
    client_auth_method: client_secret_post
    scopes: ["openid", "profile"]         # bewusst ohne "email" (Datensparsamkeit)
    authorization_endpoint: "https://__DRUPAL_HOST__/oauth/authorize"   # Browser
    token_endpoint: "https://__DRUPAL_HOST__/oauth/token"              # intern via Proxy-Alias
    userinfo_endpoint: "https://__DRUPAL_HOST__/oauth/userinfo"
    jwks_uri: "https://__DRUPAL_HOST__/oauth/jwks"
    user_mapping_provider:
      config:
        localpart_template: "u{{ user.sub }}"        # pseudonym: Drupal-UID, kein Klarname
        display_name_template: "{{ user.preferred_username or user.name }}"
    allow_existing_users: false

# Die eigene Chat-Oberfläche braucht keine Rückfrage nach dem Drupal-Login (ADR-0064).
sso:
  client_whitelist: ["https://__CHAT_HOST__/"]

# --- Benachrichtigungs-Bot (Application Service, ADR-0012) ---
app_service_config_files:
  - /run/synapse/appservice-dcbot.yaml
