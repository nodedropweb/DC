# ADR-0010: SSO – Drupal (simple_oauth) als OIDC-Provider für Synapse
**Status:** teilweise umgesetzt, **blockiert durch fehlenden `nonce`** · **Datum:** 2026-12-17
**Kontext:** ADR-0008 verlangt SSO mit Drupal als Identity-Provider. Entscheidung des Auftraggebers: `drupal/simple_oauth` (6.1.5), kein weiteres OIDC-Modul. Dessen OpenID-Connect-Teil ist eingebaut (`/oauth/authorize`, `/oauth/token`, `/oauth/userinfo`, `/oauth/jwks`), es gibt aber **keine** Discovery (`.well-known`).
**Entscheidung / Umsetzung:**
- Synapse: `oidc_providers` mit `discover: false` und expliziten Endpunkten, `password_config` aus, Scopes nur `openid profile` (keine E-Mail), Matrix-ID `u<Drupal-UID>` (pseudonym), `allow_existing_users: false`.
- Interner Verkehr: Caddy trägt im Netz `edge` den Alias `${DRUPAL_HOST}`; Synapse ruft Token-/Userinfo-/JWKS-Endpunkte per HTTPS intern ab (Synapse erzwingt HTTPS). Der Issuer ist immer `https://<Host>/` (so bildet ihn simple_oauth).
- Entwicklung: `compose.dev.yaml` lässt Synapse der lokalen Caddy-CA vertrauen.
- Einrichtung in Drupal: `scripts/setup-oidc.sh` (Module, Schlüssel unter `private/keys`, OIDC-Client `synapse` mit Secret aus `secrets/`, ohne Zustimmungsdialog).
**Im Test bestätigt:** Synapse lädt den Provider und ruft JWKS ab; Weiterleitung Synapse → Drupal-Login → Autorisierungscode → Synapse-Callback funktioniert.
**Blocker:** Synapse sendet einen `nonce` und verlangt ihn im ID-Token zurück (Replay-Schutz, nicht abschaltbar). `simple_oauth` 6.1.5 und der Zweig 6.1.x geben keinen `nonce` aus ⇒ „Missing nonce claim“, Login scheitert.
**Optionen:** (a) kleines eigenes Modul bzw. Patch, das den `nonce` mit dem Auth-Code speichert und ins ID-Token schreibt; (b) anderer OIDC-Provider; (c) Provisionierung über Admin-API statt SSO (verworfen in ADR-0008).
