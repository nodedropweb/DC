# ADR-0063: Synapse aktuell halten und verwalten

Status: Upgrade akzeptiert, Admin-Oberfläche offen · Datum: 2026-12-19

## Kontext
Synapse stand auf 1.120.0 (Ende 2024). 1.167.1 schließt mehrere Sicherheitslücken.

## Entscheidung
- Standardwert in `compose/matrix.yaml` auf 1.167.1. Ein gesetztes `SYNAPSE_IMAGE` in `.env` überschreibt ihn und muss mitgezogen werden.
- Vor jedem Upgrade: `pg_dump` der Synapse-Datenbank (ohne Daten aus `e2e_one_time_keys_json`) und Kopie von `signing.key`, danach die Upgrade-Hinweise aller übersprungenen Versionen lesen.
- Releases verfolgen (github.com/element-hq/synapse/releases); Sicherheitsreleases zeitnah einspielen.

## Verwaltung
Nachrichten werden nach 365 Tagen gelöscht, IP-Adressen nach 28 Tagen (schon konfiguriert). Laufend nötig: Updates, Sicherung, Speicher beobachten, Konten löschen (`scripts/matrix-delete-user.sh`).

## Admin-Oberfläche (nicht installiert)
| | Ketesa (Nachfolger von synapse-admin) | Element Admin |
|---|---|---|
| Läuft mit unserem Synapse | ja (ab 1.150) | nein, braucht Matrix Authentication Service |
| Lizenz | Apache-2.0 | AGPL-3.0 oder kommerziell |

Caddy sperrt `/_synapse/admin/*` nach außen. Diese Sperre bleibt: Eine Oberfläche gehört auf den Server selbst, erreichbar nur über SSH-Tunnel. Die Anmeldung ist ungetestet; wegen abgeschalteter Passwörter braucht es ein Drupal-Konto mit Admin-Recht in Synapse oder ein Zugriffstoken.
