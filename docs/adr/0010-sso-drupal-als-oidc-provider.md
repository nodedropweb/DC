# ADR-0010: SSO – Drupal (simple_oauth) als OIDC-Provider für Synapse
**Status:** akzeptiert, umgesetzt (nonce-Lücke geschlossen durch ADR-0011) · **Datum:** 2026-12-17
**Kontext:** ADR-0008 verlangt SSO mit Drupal als Identity-Provider. Entscheidung des Auftraggebers: `drupal/simple_oauth` (6.1.5), kein weiteres OIDC-Modul. Dessen OpenID-Connect-Teil ist eingebaut (`/oauth/authorize`, `/oauth/token`, `/oauth/userinfo`, `/oauth/jwks`), es gibt aber **keine** Discovery (`.well-known`).
**Entscheidung / Umsetzung:**
- Synapse: `oidc_providers` mit `discover: false` und expliziten Endpunkten, `password_config` aus, Scopes nur `openid profile` (keine E-Mail), Matrix-ID `u<Drupal-UID>` (pseudonym), `allow_existing_users: false`.
- Interner Verkehr: Caddy trägt im Netz `edge` den Alias `${DRUPAL_HOST}`; Synapse ruft Token-/Userinfo-/JWKS-Endpunkte per HTTPS intern ab (Synapse erzwingt HTTPS). Der Issuer ist immer `https://<Host>/` (so bildet ihn simple_oauth).
- Entwicklung: `compose.dev.yaml` lässt Synapse der lokalen Caddy-CA vertrauen.
- Einrichtung in Drupal: `scripts/setup-oidc.sh` (Module, Schlüssel unter `private/keys`, OIDC-Client `synapse` mit Secret aus `secrets/`, ohne Zustimmungsdialog).
**Im Test bestätigt:** Synapse lädt den Provider und ruft JWKS ab; Weiterleitung Synapse → Drupal-Login → Autorisierungscode → Synapse-Callback funktioniert.
**Ursprünglicher Blocker:** Synapse sendet einen `nonce` und verlangt ihn im ID-Token zurück; `simple_oauth` 6.1.5 (und 6.1.x) gibt keinen aus. Gelöst durch das Mini-Modul `dc_oidc`, siehe ADR-0011.
**Ende-zu-Ende geprüft (Browser, Dev-Stack):** Synapse-SSO-Start → Drupal-Login → Code → ID-Token mit `nonce` → Synapse-Bestätigung → `m.login.token` → Matrix-Nutzer `@u1:<server_name>`.
**Betrieb:** Synapse holt beim Start den JWKS von Drupal. Bei einem frischen Stack läuft es in `restart: unless-stopped` so lange neu, bis `scripts/setup-oidc.sh` gelaufen ist (danach `docker compose restart synapse` beschleunigt es).
