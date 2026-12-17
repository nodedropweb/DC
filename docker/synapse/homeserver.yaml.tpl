# Privacy-by-Design-Defaults (ADR-0006). Platzhalter werden von render-config.sh ersetzt.
server_name: "__SERVER_NAME__"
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
trusted_key_servers: []
suppress_key_server_warning: true
