# Systemanforderungen (Stand 2026-12-19)

## Was läuft
Neun Dauerdienste in Docker: Caddy (TLS), nginx, PHP (Drupal), Cron, MariaDB 11.4, Redis 7.4, Synapse (Matrix), PostgreSQL 16 für Synapse und Element Web (Chat, Image ca. 0,3 GB). Mailpit ist nur für die Entwicklung; live braucht es einen SMTP-Zugang.

## Messung auf dem Testsystem (Leerlauf, fast keine Nutzer)
| Dienst | Arbeitsspeicher |
|---|---|
| Synapse + PostgreSQL | ca. 170 MB |
| Drupal (PHP, nginx, Cron) | ca. 70 MB, PHP darf bis 1 GB |
| MariaDB | ca. 100–130 MB |
| Caddy, Redis | ca. 25 MB |
| Images zusammen | ca. 2,1 GB |

Das ist **kein Lasttest**. Unter Last und mit dem Altbestand steigt der Bedarf deutlich.

## Empfehlung (Schätzung, nicht gemessen)
| | Probebetrieb | Echtbetrieb |
|---|---|---|
| vCPU | 2 | 4 |
| RAM | 4 GB | 8 GB |
| SSD | 40 GB | 80 GB und mehr, je nach Altbestand |

## Voraussetzungen
- Linux-Server mit Root-Zugriff, Docker und Docker Compose. Klassisches Shared Hosting reicht nicht.
- Ports 80 und 443 frei. Läuft dort schon ein Webserver, muss er davor geschaltet oder ein eigener Server genommen werden.
- Drei Hostnamen mit DNS-Einträgen: Drupal, Matrix (`MATRIX_HOST`) und Chat (`CHAT_HOST`).
- `MATRIX_SERVER_NAME` vor dem ersten Start festlegen; er lässt sich später nicht ändern.
- SMTP-Zugang, Datensicherung für beide Datenbanken, Dateien und Synapse-Daten (`docs/backup.md`), dazu ein zweiter Speicherort.
- Zeitplan für `scripts/matrix-austritt.sh` (alle 5 Minuten).
- Föderation ist abgeschaltet (keine Verbindung zu fremden Matrix-Servern).

## Vor dem Live-Betrieb
- Synapse ist auf 1.167.1 (ADR-0063). Ein `SYNAPSE_IMAGE` in `.env` überschreibt das.
- Synapse startet nur, wenn es die Drupal-Anmeldung (OIDC) unter dem öffentlichen Hostnamen per HTTPS erreicht. Ohne laufenden Proxy startet es in einer Schleife neu.
- Der Bau des Release-Images ist nach der letzten Änderung noch nicht geprüft (ADR-0060).

## WhatsApp
| | Brücke `mautrix-whatsapp` | WhatsApp Business Cloud API |
|---|---|---|
| Art | Verknüpftes Gerät, inoffiziell | Offiziell von Meta |
| Braucht | Telefon mit WhatsApp, regelmäßig online; eigene Datenbank | Geschäftskonto, genehmigte Vorlagen |
| Kosten | keine Gebühr | je nach Nachricht gebührenpflichtig |
| Risiko | Kontosperrung | Meta erhält Telefonnummern |
| Passt zu | Experiment mit Wegwerfnummer | Benachrichtigungen mit eigenem Opt-in |

Siehe [ADR-0041](adr/0041-anbindbare-messenger.md): dort sind Puppeting und WhatsApp bisher nicht vorgesehen. Ein Test ändert daran nichts, ein Betrieb bräuchte einen neuen ADR.

## Kostenlose Alternativen zur Business-API
| Weg | Bemerkung |
|---|---|
| Matrix (läuft) und E-Mail | ohne Dritte bzw. über den eigenen Mailserver |
| Web-Push im Browser | zusätzlicher Kanal, Zustellung über den Dienst des Browserherstellers |
| Telegram-Bot | offizielle, kostenlose Bot-API; Telegram sieht die Nachrichten |
| Signal | keine offizielle Bot-Schnittstelle |

## Später
MCP-Server, damit Agenten Beiträge abrufen können (erst wenn Matrix steht).
