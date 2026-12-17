# DC – Drupal Center (Relaunch)

Neuer Entwurf für das Drupal Center: Drupal-Backend, Matrix/Synapse für Omnichannel-Benachrichtigungen, modernes Frontend mit Discourse-/Stack-Overflow-Dynamik. Privacy by Design ist verbindlich.

## Schnellstart (Entwicklung)
```bash
cp .env.example .env
./scripts/init-secrets.sh
docker compose config -q                 # Konfiguration prüfen
docker compose up -d                     # Drupal, DB, Redis, Proxy
docker compose --profile matrix up -d    # zusätzlich Synapse
```
Die Drupal-Codebase (`./web`, via Composer) ist noch nicht angelegt – siehe Fahrplan.

## Architektur im Überblick
```
Internet ─► proxy (Caddy) ─► web (nginx) ─► php (fpm) ─┬─► drupal-db (PostgreSQL)
                │                                      ├─► redis (nur Cache)
                └────────────► synapse ◄───────────────┘ (Brücke: bridge-matrix)
                                  └─► synapse-db (PostgreSQL)
```
| Datei | Zweck |
|---|---|
| `compose.yaml` | Wurzel: `include`, Netze, Secrets, Volumes |
| `compose/proxy.yaml` · `drupal.yaml` · `database.yaml` · `cache.yaml` · `matrix.yaml` | je ein Verantwortungsbereich |
| `docker/` | Dockerfile, nginx-, Caddy- und Synapse-Konfiguration |
| `docs/adr/` | Architekturentscheidungen (ADR-0001 bis -0007) |

## Fortschritt
- [x] 2026-12-17 · Schritt 1: Modulare Compose-Struktur, Netzsegmentierung, Secrets, Privacy-Defaults, ADR-0001–0007 (`docker compose config` validiert; Container noch **nicht** gestartet/getestet)
- [ ] Schritt 2: Drupal-Codebase (Composer, Redis-Modul, Settings über Secrets), Healthchecks im Lauf testen
- [ ] Schritt 3: Drupal↔Matrix-Anbindung (Benachrichtigungen, Konten-Provisionierung)
- [ ] Schritt 4: Frontend-Konzept (Discourse-/Stack-Overflow-Dynamiken: Votes, Reputation, Akzeptierte Antworten)
- [ ] Schritt 5: Backup/Restore, Monitoring, Produktions-Härtung, DSGVO-Dokumentation (VVT, Löschkonzept)

## Offene Fragen (Stand Schritt 1)
1. **Datenbank:** PostgreSQL für Drupal (aktueller Entwurf) oder MariaDB/MySQL (bessere Contrib-Erfahrung im Team)?
2. **Frontend:** Decoupled (Next.js/Nuxt gegen JSON:API) oder Drupal-Theme (SDC) mit progressiver Verbesserung? Beeinflusst Compose um einen `frontend`-Dienst.
3. **Matrix-Föderation:** Dauerhaft aus (maximale Privacy) oder später Anbindung an öffentliche Matrix-Welt?
4. **Matrix-Konten:** Provisionierung durch Drupal (SSO/OIDC mit Drupal als IdP) oder getrennte Konten?
5. **Hosting/Proxy:** Zielumgebung (Single-Host, Swarm, Kubernetes)? Existiert bereits ein Reverse-Proxy/Zertifikatsmanagement?
6. **Domains:** Endgültige Hostnamen; der Matrix-`server_name` ist später nicht mehr änderbar.
7. **Drupal-Version/Distribution:** Drupal 11 vanilla, Recipe oder Starterkit? Migration von Bestandsdaten aus dem alten Drupal Center?
8. **Betrieb:** Erwartetes Nutzer-/Lastvolumen und Aufbewahrungsfristen (beeinflusst Retention und Ressourcen-Limits).
