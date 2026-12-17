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
Internet ─► proxy (Caddy) ─► web (nginx) ─► php (fpm) ─┬─► drupal-db (MariaDB)
                │                                      ├─► redis (nur Cache)
                └────────────► synapse ◄───────────────┘ (Brücke: bridge-matrix)
                                  └─► synapse-db (PostgreSQL)
```
| Datei | Zweck |
|---|---|
| `compose.yaml` | Wurzel: `include`, Netze, Secrets, Volumes |
| `compose/proxy.yaml` · `drupal.yaml` · `database.yaml` · `cache.yaml` · `matrix.yaml` | je ein Verantwortungsbereich |
| `docker/` | Dockerfile, nginx-, Caddy- und Synapse-Konfiguration |
| `docs/adr/` | Architekturentscheidungen (ADR-0001 bis -0008) |

## Fortschritt
- [x] 2026-12-17 · Schritt 1: Modulare Compose-Struktur, Netzsegmentierung, Secrets, Privacy-Defaults, ADR-0001–0007 (`docker compose config` validiert; Container noch **nicht** gestartet/getestet)
- [x] 2026-12-17 · Klärungsrunde abgeschlossen (ADR-0008); Drupal-DB auf MariaDB umgestellt (ADR-0004)
- [ ] Schritt 2: Drupal-Codebase (Composer, Redis-Modul, Settings über Secrets), Healthchecks im Lauf testen
- [ ] Schritt 3: Drupal↔Matrix-Anbindung (Benachrichtigungen, Konten-Provisionierung)
- [ ] Schritt 4: Frontend-Konzept (Discourse-/Stack-Overflow-Dynamiken: Votes, Reputation, Akzeptierte Antworten)
- [ ] Schritt 5: Backup/Restore, Monitoring, Produktions-Härtung, DSGVO-Dokumentation (VVT, Löschkonzept)

## Entscheidungen
Alle Fragen aus Schritt 1 sind beantwortet und in [ADR-0008](docs/adr/0008-projektentscheidungen-schritt-1.md) festgehalten: MariaDB, Drupal-Theme (SDC), Föderation dauerhaft aus, SSO mit Drupal als IdP, Single-Host Compose, Drupal 11 vanilla + Recipes, keine Migration, Ziel ≈ 1.000 Nutzer.

## Offen
- **Domain:** derzeit Platzhalter `*.localhost`; vor Produktivstart festlegen (Matrix-`server_name` ist unveränderlich).
