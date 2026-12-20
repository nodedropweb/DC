# Systemanforderungen (Stand 2026-12-19)

## Kurz gesagt
**Das Drupal Center braucht kaum Ressourcen.** Im Leerlauf sind es rund 400 MB Arbeitsspeicher für alle Dienste zusammen, die Images belegen etwa 2,1 GB. Zum Ausprobieren und Entwickeln genügen **4 GB RAM und 15 GB Platz**, für einen ersten Echtbetrieb sind **8 GB RAM und 30 GB Platz** großzügig. Das reicht auch für einen kleinen Server, einen Mini-PC oder einen Einplatinenrechner.

Dass es schlank bleibt, ist Absicht: Zwischenspeicher in Redis, wenige und gezielt ausgewählte Module, keine Fremddienste, selbst gehostete Schriften und Skripte. Ein Vergleich mit dem bisherigen drupalcenter.de wurde nicht gemessen; der Anspruch ist, damit nicht mehr, sondern weniger zu brauchen als bisher.

## Prozessor (x86 und ARM)
Das Projekt ist **nicht an einen Prozessortyp gebunden**. Im Code und in den Skripten steht nichts, das nur auf x86 läuft (kein `amd64`, `x86_64` oder `arm64`). Alle Docker-Images sind die üblichen offiziellen Images (Drupal, nginx, Caddy, MariaDB, Redis, PostgreSQL, Synapse, Element, Mailpit), die es für **x86-64 und ARM64** gibt. Damit sollte es laufen auf:

- normalen PCs und Servern (Intel, AMD),
- ARM-Servern und Mini-PCs (zum Beispiel Raspberry Pi 4/5 mit 64-Bit-System, Apple-Silicon-Macs mit Linux-VM),
- einem Smartphone mit echtem Linux und Docker.

**Getestet ist bisher nur x86-64.** Auf ARM ist es nicht ausprobiert; der erste Bau des PHP-Images dauert dort länger. Wer es probiert, trägt das Ergebnis bitte hier ein. Für den Betrieb zählt weniger die Leistung als Dauerbetrieb, feste Adresse und freie Ports 80 und 443; mit einem Handy ist das selten gegeben.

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

Zum bloßen Ausprobieren auf dem eigenen Rechner reichen 4 GB RAM und 15 GB Platz (siehe [Installation](installation.md)).

## Für wie viele Nutzer reicht das?
**Das ist eine grobe Schätzung. Einen Lasttest gab es nicht.** Sie beruht auf den Einstellungen im Projekt und auf Erfahrungswerten mit Drupal, nicht auf Messungen am Drupal Center.

Entscheidend ist nicht die Zahl der Konten, sondern wie viele Leute **gleichzeitig** angemeldet Seiten aufrufen. Eine Seite für Angemeldete kostet PHP und die Datenbank etwa 0,2 bis 0,5 Sekunden Rechenzeit. Besucher ohne Anmeldung bekommen die meisten Seiten aus dem Zwischenspeicher in wenigen Millisekunden und belasten den Server kaum.

| | Probebetrieb (2 vCPU, 4 GB) | Echtbetrieb (4 vCPU, 8 GB) |
|---|---|---|
| gleichzeitig aktive, angemeldete Nutzer | etwa 50 bis 100 | etwa 200 bis 400 |
| Besucher ohne Anmeldung gleichzeitig | mehrere hundert | über tausend |
| Konten insgesamt | kein Engpass (Zehntausende möglich) | kein Engpass |

Dazu gilt:
- **PHP-Prozesse:** Das PHP-Image startet mit höchstens **5 gleichzeitigen PHP-Prozessen** (`pm.max_children = 5`, Voreinstellung). Für den Echtbetrieb sollte man das auf 10 bis 15 anheben, sonst warten Anfragen, obwohl der Server noch Luft hat. Das ist noch nicht umgesetzt.
- **Chat (Matrix):** Er läuft getrennt, braucht aber eigenen Arbeitsspeicher und wächst mit der Zahl der Räume und Nutzer.
- **Altbestand:** Wenn die alte Datenbank übernommen wird (ADR-0079), wachsen Datenbank und Suchindex, und der Bedarf an Platz und Arbeitsspeicher steigt.
- **Belastung messen:** Vor dem Echtbetrieb gehört ein Lasttest dazu (zum Beispiel mit `k6` oder `ab` gegen die Startseite, eine Frage und die Suche, mit angemeldeten Nutzern). Dann ersetzen echte Zahlen diese Schätzung.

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
