<div align="center">

# Drupal Center

**Sieht aus wie das Drupal Center. Ist es aber nicht.**<br>
Eine neue Version davon, auf modernem Drupal: Fragen, Wissen und Termine der deutschsprachigen Community an einem Ort.

![Drupal](https://img.shields.io/badge/Drupal-11.5-0779bf) ![PHP](https://img.shields.io/badge/PHP-8.5-777bb4) ![Privacy by Design](https://img.shields.io/badge/Privacy-by_Design-55761a) ![Status](https://img.shields.io/badge/Status-in_Entwicklung-orange) [![Lizenz](https://img.shields.io/badge/Lizenz-GPL--3.0-blue)](LICENSE)

<img src="docs/bilder/handbuch.jpg" alt="Handbuch des neuen Drupal Center im Design Legacy" width="820">

[Was drin ist](#was-drin-ist) · [Bilder](#bilder) · [Loslegen](#schnellstart-entwicklung) · [Installation](docs/installation.md) · [Aufbau](#architektur-im-überblick) · [Fortschritt](#fortschritt)

</div>

> [!NOTE]
> Das Projekt ist in Entwicklung und noch nicht öffentlich. Impressum und Datenschutzerklärung enthalten Platzhalter.

## Was drin ist

| | |
|---|---|
| **Fragen und Antworten** | Kategorien, Stimmen, markierte Lösung, Filter nach Drupal-Version, Code-Hervorhebung |
| **Handbuch** | Als Buch zum Durchblättern, mit Teil zu Drupal 12; Beiträge prüft die Moderation |
| **FAQ** | Für Einsteiger, in einfacher Sprache |
| **Treffen** | Veranstaltungen, Usergroups, Ausschreibungen, Neuigkeiten und Sicherheitsmeldungen |
| **Mitmachen** | Abzeichen, Bestenliste, Benachrichtigungen (Glocke, auf Wunsch Matrix oder Telegram) |
| **Darstellung** | Standard „Legacy“, weitere Farbschemas, Dunkelmodus, Schriftgröße, Kontrast; zweites Theme „Drupal EU“ |
| **Datenschutz** | Alles vom eigenen Server, fremde Medien erst nach Klick, Konto selbst löschbar |

**Was das Ganze erst rund macht:** Die Beiträge und Links des bisherigen drupalcenter.de sollen so weit wie möglich mitkommen. Dazu gibt es einen Vorschlag ([ADR-0079](docs/adr/0079-alte-datenbank-uebernehmen.md)); Zugriff und Erlaubnis fehlen noch.

## Schlank im Betrieb

Das Drupal Center braucht **kaum Ressourcen**: im Leerlauf rund 400 MB Arbeitsspeicher für alle Dienste, etwa 2,1 GB für die Images. Zum Ausprobieren genügen **4 GB RAM und 15 GB Platz**, für einen ersten Echtbetrieb sind **8 GB RAM und 30 GB Platz** großzügig. Es ist **nicht an x86 gebunden**: Alle Images gibt es auch für ARM64, es sollte also auf einem Raspberry Pi oder einem Linux-Smartphone laufen. Getestet ist bisher nur x86-64. Der Anspruch ist, weniger zu brauchen als das bisherige drupalcenter.de, gemessen wurde der Vergleich noch nicht. Als grobe Schätzung (nicht gemessen) reicht der Probebetrieb für etwa 50 bis 100 gleichzeitig angemeldete Nutzer, der Echtbetrieb für einige hundert. Mehr in den [Systemanforderungen](docs/systemanforderungen.md).

## Bilder

| FAQ | Veranstaltungen |
|---|---|
| ![FAQ für Einsteiger](docs/bilder/faq.jpg) | ![Veranstaltungen](docs/bilder/veranstaltungen.jpg) |

| Design „Drupal e.V.“ | Design „Dracula“ (dunkel) |
|---|---|
| ![Kategorien im Design Drupal e.V.](docs/bilder/design-drupal-ev.jpg) | ![Kategorien im Design Dracula](docs/bilder/design-dracula.jpg) |

<details>
<summary>Theme „Drupal EU“</summary>

![Seite Übersetzen im Theme Drupal EU](docs/bilder/theme-drupal-eu.png)

Foto im Sechseck: Arturo A / Pexels.

</details>

## Schnellstart (Entwicklung)

Du brauchst Docker mit Compose. Eine ausführliche Anleitung Schritt für Schritt für **Ubuntu** und **Windows mit WSL** steht in [docs/installation.md](docs/installation.md); hier die Kurzfassung:

```bash
cp .env.example .env
./scripts/init-secrets.sh
docker compose up -d --build             # Drupal, DB, Redis, Proxy
./scripts/install-drupal.sh              # einmalig: composer install + drush site:install
./scripts/setup-community.sh             # einmalig: Forum, FAQ, Profil, Theme
```

<details>
<summary>Weitere Funktionen einrichten (je einmalig)</summary>

```bash
./scripts/setup-oidc.sh                  # SSO-Client für Synapse (danach: docker compose restart synapse)
./scripts/setup-notifications.sh         # Danse, Push Framework, Matrix-Kanal
./scripts/setup-usergroups.sh            # Usergroup-Liste /usergroups
./scripts/setup-seiten.sh                # Impressum, Datenschutz, Kontakt, Team, Verhaltensregeln, Infos
./scripts/setup-suche.sh                 # Volltextsuche /suche
./scripts/setup-spamschutz.sh            # Spam-Schutz und Rolle „Moderation“
./scripts/setup-mail.sh                  # Mailversand, Registrierung (Dev: Mailpit, http://localhost:8025)
./scripts/setup-neuigkeiten.sh           # Neuigkeiten, Versionen, Sicherheitsmeldungen
./scripts/setup-medien.sh                # externe Videos und Bilder nach Klick
./scripts/setup-mediathek.sh             # Medienbibliothek, Lightbox (Colorbox), vorhandene Bilder einlesen
./scripts/setup-rundgaenge.sh            # geführte Rundgänge für Besucher und Administration (Tour)
./scripts/setup-admin-uebersicht.sh      # einheitlicher Einstieg in die Verwaltung unter /admin/dc
./scripts/setup-verwaltung.sh            # Verwaltungsseiten
./scripts/setup-messenger.sh             # Telegram und Discord (Token vorher in secrets/)
./scripts/setup-theme-eu.sh              # zweites Theme „Drupal EU“
docker compose --profile matrix up -d    # zusätzlich Synapse
```

</details>

Tests: `./scripts/test.sh` (Unit- und Kernel-Tests mit SQLite, die Drupal-Datenbank bleibt unberührt).

Der Code liegt in `drupal/` (Composer-Root, Docroot `drupal/web`), die eigenen Module unter `drupal/web/modules/custom`, die Themes unter `drupal/web/themes/custom`.

<details>
<summary><strong>Fehlersuche unter WSL 2 (Seite zeigt 502)</strong></summary>

**Seite zeigt 502, PHP erreicht Datenbank oder Redis nicht („Operation timed out“).** Ursache war zweimal derselbe Konflikt: Alle WSL-Distros teilen sich ein Netzwerk samt Firewall-Regeln. Läuft in einer zweiten Distro ebenfalls ein Docker-Dienst, schreibt dieser beim Start seine Regeln über die der Compose-Netze, und die Container verlieren sich. Erkennbar daran, dass `iptables-save` für die aktiven `br-…`-Brücken keine Regeln mehr enthält, dafür aber für ungenutzte Brücken einer anderen Docker-Installation.

- **Abhilfe:** Docker nur in einer Distro betreiben. In jeder anderen `sudo systemctl disable --now docker.service docker.socket`.
- **Sofort reparieren:** In der Docker-Distro `sudo systemctl restart docker`, warten bis alle Container „healthy“ sind, dann `docker compose exec php vendor/bin/drush cr`.
- **Zustand sichern, bevor man neu startet:** `iptables-save`, `ip -br addr`, `docker network ls` und ein TCP-Test von `php` zu `drupal-db:3306` genügen, um einen Fall mit der gesunden Lage zu vergleichen.

</details>

## Architektur im Überblick

```mermaid
flowchart LR
  I([Internet]) --> P[proxy · Caddy] --> W[web · nginx] --> F[php · fpm]
  F --> D[(MariaDB)]
  F --> R[(Redis · nur Cache)]
  P --> S[Synapse]
  F <-->|bridge-matrix| S
  S --> PG[(PostgreSQL)]
```

| Datei | Zweck |
|---|---|
| `compose.yaml` | Wurzel: `include`, Netze, Secrets, Volumes |
| `compose/proxy.yaml` · `drupal.yaml` · `database.yaml` · `cache.yaml` · `matrix.yaml` | je ein Verantwortungsbereich |
| `docker/` | Dockerfile, nginx-, Caddy- und Synapse-Konfiguration |
| `docs/adr/` | Entscheidungsprotokolle, Index in [docs/adr/README.md](docs/adr/README.md) |

## Weiterlesen

- [**Installation Schritt für Schritt (Ubuntu und WSL)**](docs/installation.md)
- [Entscheidungen (ADRs)](docs/adr/README.md)
- [Datenschutz](docs/datenschutz/)
- [Systemanforderungen](docs/systemanforderungen.md) · [Drupal 12](docs/drupal-12-bericht.md) · [Sicherung](docs/backup.md)
- [Abgleich mit drupalcenter.de](docs/abgleich-drupalcenter-de.md)

<details>
<summary><strong>Was ist ein ADR?</strong></summary>

**ADR** steht für *Architecture Decision Record*, auf Deutsch „Entscheidungsprotokoll“. Es ist eine kurze Textdatei, die **eine** wichtige Entscheidung festhält, damit man später nachlesen kann, *warum* etwas so gebaut wurde und nicht anders.

- **Wann:** bei Entscheidungen, die man später sonst nicht mehr versteht oder bei denen es echte Alternativen gab (z. B. welches Modul, welche Datenschutz-Lösung, welcher Aufbau). Kleine Korrekturen und reine Fehlerbehebungen brauchen keinen.
- **Aufbau:** drei Teile: *Kontext* (was war das Problem?), *Entscheidung* (was gilt jetzt?), *Folgen* (was ist danach zu beachten?). Oben stehen Status und Datum.
- **Ablage:** `docs/adr/NNNN-kurztitel.md`, die nächste freie Nummer nehmen und die Datei im Index `docs/adr/README.md` eintragen. Der Status ist `vorgeschlagen`, `akzeptiert` oder `ersetzt`.
- **Ändern:** Eine Entscheidung wird nicht umgeschrieben, sondern mit einem Nachtrag ergänzt oder durch ein neues ADR ersetzt. So bleibt die Geschichte lesbar.
- **Beispiele:** ADR-0054 (warum Klaro und nicht Better Embed), ADR-0055 (Drupal-12-Kompatibilität), ADR-0056 (Datenschutzerklärung nach Klaro).

</details>

## Fortschritt

<details>
<summary>Alle Schritte anzeigen</summary>

- [x] 2026-12-17 · Schritt 1: Modulare Compose-Struktur, Netzsegmentierung, Secrets, Privacy-Defaults, ADR-0001–0007 (`docker compose config` validiert; Container noch **nicht** gestartet/getestet)
- [x] 2026-12-17 · Klärungsrunde abgeschlossen (ADR-0008); Drupal-DB auf MariaDB umgestellt (ADR-0004)
- [x] 2026-12-17 · Schritt 2: Drupal-11-Codebase (`drupal/`), `settings.php` aus Secrets, Redis-Anbindung, Install-Skript, Stack im Lauf getestet (ADR-0009)
- [ ] Schritt 3: Drupal↔Matrix-Anbindung
  - [x] SSO per `simple_oauth` + Mini-Modul `dc_oidc` für den `nonce` (ADR-0010/0011): Ende-zu-Ende im Browser geprüft (Drupal-Login → Matrix-Nutzer `@u1:…`)
  - [x] Benachrichtigungen „Neue Antworten“ (ADR-0012): Danse + Push Framework + eigener Matrix-Kanal `dc_pf_matrix`, Bot als Application Service, Opt-in standardmäßig aus; Ende-zu-Ende per Skript geprüft
  - [x] Nachrichtentext datensparsam („Neue Antwort auf „<Frage>“: <URL>“), Cron-Dienst, Fall „kein Matrix-Konto“ getestet
  - [x] Unit- und Kernel-Tests für `dc_oidc` und `dc_pf_matrix` (27 Tests grün, ADR-0013): `./scripts/test.sh`
  - [x] Eigene Aufgabe: `mglaman/drupalorg-cli` ausgewertet → [docs/drupalorg-cli.md](docs/drupalorg-cli.md), Skript `scripts/check-module.sh` (Modulbewertung über die Drupal.org-API)
- [ ] Schritt 4: Frontend-Konzept (Discourse-/Stack-Overflow-Dynamiken)
  - [x] Backend-Logik `dc_community` auf Voting API: Up-/Downvotes, akzeptierte Antwort, Reputation (berechnet, nicht gespeichert), kein IP-Hash (ADR-0014); 34 Tests grün
  - [x] SDC-Theme `dc_theme` + Komponente `vote-buttons`, POST-/CSRF-Routen, Berechtigungen, `scripts/setup-community.sh` (ADR-0015); 40 Tests grün, **noch nicht im Browser getestet**
  - [x] FAQ (`dc_faq`, bearbeitbar durch Rolle `faq_editor`, ADR-0016), Profilfelder Rolle/Firma/Soziale Links (`dc_profile`), Reputation + Badges im Profil (ADR-0017); 52 Tests grün, nicht im Browser getestet
  - [x] Theme-Redesign (Discourse-artig, Dunkelmodus, selbst gehostete Schriften, Komponenten für Kopf/Kategorien/Themenzeile; ADR-0018) – mit Beispieldaten gerendert, noch nicht an echte Daten angebunden
  - [x] Forum `dc_forum` (Kategorien, Fragen/Antworten, Filterliste, Dunkel als Standard mit Umschalter; ADR-0019); 71 Tests grün, **im Browser durchgespielt** (Fragen → Antworten → Voten → Akzeptieren → Profil)
  - [x] Deutsche Oberfläche `dc_de` (Deutsch als Standard, Übersetzungen im Repo, kein externer Abruf; ADR-0020); 73 Tests grün
  - [x] Antworten sortiert (akzeptiert, Bewertung, Alter), Reiter im Theme; 74 Tests grün
  - [x] Docker-Lauf mit MariaDB/nginx/Caddy/Synapse: Browser-Durchlauf grün; Update-Feeds abgeschaltet, obsolete Kernteile entfernt (ADR-0021); Redis-Cache und Matrix-SSO-Login noch ungeprüft
  - [x] Matrix-Ende-zu-Ende (SSO-Login, Opt-in, Frage → Antwort → Cron → Matrix-Nachricht) im Stack bestanden; 3 Fehler gefunden und behoben (ADR-0022); 75 Tests grün
  - [x] Datenschutzdokumentation (`docs/datenschutz/`: Verarbeitungsverzeichnis, Löschkonzept, Betroffenenrechte, TOMs, Datenschutzerklärung-Entwurf, DSFA-Schwellwert; ADR-0023); dabei 4 Lücken im Code geschlossen (Kommentar-IP, nginx-Zugriffslog, Stimmen gelöschter Konten, Datenexport `drush dc:user-export`); 78 Tests grün; juristische Prüfung steht aus
  - [x] Matrix-Kontolöschung (`scripts/matrix-delete-user.sh`), Aufbewahrung Danse 30 Tage/Push-Queue 7 Tage, Token-Laufzeiten 5 Min., keine Fremdserver im SSO (ADR-0024); im Stack geprüft; 79 Tests grün
  - [x] Barrierefreiheit: axe-core-Prüfung (9 Seiten, Dunkel/Hell/mobil), Überschriften, H1, Kontrast, Marken-Link korrigiert; 2 Restbefunde im Kernmarkup (ADR-0025); 80 Tests grün
  - [x] FAQ: WYSIWYG-Editor CKEditor 5 (Kern, ohne Fremdanfragen), Update-Hook für Bestandsinstallationen (ADR-0026); 81 Tests
  - [ ] Offen: Hoster/Mail-AVV, Backup-Frist, WYSIWYG, Barrierefreiheitstest, Redis (phpredis) prüfen, Element-Client/Push prüfen, eigenes Basistheme statt Stable 9
  - [ ] Fragenliste (Views), Frageformular, Sortierung (akzeptierte zuerst), WYSIWYG für FAQ, Browser-/Barrierefreiheitstest
- [x] 2026-12-17 · Abgleich mit dem Bestand drupalcenter.de: Lückenliste und Befunde aus dem Dev-Lauf unter WSL in [docs/abgleich-drupalcenter-de.md](docs/abgleich-drupalcenter-de.md) (Registrierung/Mail, Suche, Foren, Migration, Moderation offen)
- [x] 2026-12-17 · ADR-0027: Altbestand drupalcenter.de nur als Archiv-Import aus öffentlichen Seiten (kein DB-Zugriff, keine Nutzer); Erlaubnis des Teams und Importtechnik offen
- [x] 2026-12-18 · Registrierung, Passwort-Reset und Mailversand (ADR-0028): Modul `smtp`, Mailpit im Dev-Stack, `scripts/setup-mail.sh`; im Dev-Stack geprüft, Produktions-SMTP, deutsche Mailtexte und Spam-Schutz offen
- [x] 2026-12-18 · Spam-Schutz (Honeypot) und Rolle „Moderation“ (ADR-0029): im Dev-Stack geprüft (Bots blockiert, Moderator ohne Admin-Rechte); Meldefunktion, Konten sperren, Rate-Limits und Datenschutzdokumentation (IP in `honeypot_user`) offen
- [x] 2026-12-18 · Volltextsuche `/suche` über Fragen, Antworten und FAQ (Search API mit Datenbank-Backend, Modul `dc_search`, ADR-0030): im Dev-Stack geprüft (Treffer, zurückgehaltene Antworten unauffindbar, keine Suchbegriffe im Protokoll); Solr, Kategorie-Filter und Messung mit Altbestand offen. Nach `composer require` den PHP-Container neu starten
- [x] 2026-12-18 · Usergroup-Liste `/usergroups` (Modul `dc_usergroups`, ADR-0031): Inhaltstyp mit Redaktionsrolle, 18 Startdaten mit Quelle und Aktivitätsstufe (drupal.org 12.12.2026 als aktuelle Quelle), Kernel-Test (5 Tests); Aktivität der älteren Einträge noch nicht bei den Gruppen bestätigt
- [x] 2026-12-18 · Foren-Kategorien als Baum (ADR-0032): 14 Kategorien nach dem Vorbild von drupalcenter.de (Module → Views, Modul-Entwicklung, Modulsuche; Community → Marketing, Diskussionen rund ums Drupalcenter), Update erhält vorhandene IDs, Oberkategorien zeigen Fragen der Unterkategorien, Beschreibung je Kategorie; 23 Kernel-Tests grün; Drupal Jobs, Handbuch-Forum und Weiterleitung alter Forenadressen offen
- [x] 2026-12-18 · Drupal-Version an der Frage (ADR-0033): optionales Feld (11 bis 7, älter), Marke in der Themenzeile, Meta-Zeile der Fragenseite, Filterleiste kombinierbar mit Kategorie und Neu/Unbeantwortet/Gelöst/Top; Update für bestehende Seiten; 29 Kernel-Tests grün; Version in der Suche und Block „Forenthemen mit Version“ offen
- [x] 2026-12-18 · Feste Seiten (Modul `dc_pages`, ADR-0034): Impressum, Datenschutz (aus dem Entwurf), Kontakt, Team, Verhaltensregeln, Infos mit Fußzeilen-Links und Rolle „Seitenredaktion“; Lücken mit PLATZHALTER markiert, `scripts/check-pflichtseiten.sh` und Statusseite melden, was vor dem Livegang offen ist; 9 Kernel-Tests grün; **Inhalte und rechtliche Prüfung durch das Team offen**
- [x] 2026-12-18 · Modernes Erscheinungsbild (ADR-0035): Dracula-Palette (freies Schema, MIT) in Dunkel, eigenes helles Gegenstück, Verlaufs-Akzent, Karten, halbtransparente Kopfzeile; alle Textfarben WCAG AA (`scripts/pruefe-kontraste.py`); im Dev-Stack in Dunkel, Hell und mobil angesehen; Browser-Tests (Safari, Firefox) und axe offen
- [x] 2026-12-19 · Kopfbereich der Fragenliste und Navigation (ADR-0036): großer Kopfbereich mit Titel, Suche, „Frage stellen“/„Registrieren“ und Zahlen (Fragen, Antworten, gelöst); Theme-Regionen `primary_menu` und `secondary_menu` mit Menüblöcken (Hauptnavigation: Fragen, FAQ, Usergroups, Über Drupal Center; Zweitnavigation: Konto); 37 Kernel-Tests grün
- [x] 2026-12-19 · Usergroups als Raster oder Liste (ADR-0037): Umschalter per Link ohne Cookie, Logo-Feld (nur PNG/JPG/WebP, lokal verkleinert, keine Fremdserver), Anfangsbuchstaben-Kachel als Ersatz; echte Logos nur mit Erlaubnis der Gruppen; 10 Kernel-Tests grün
- [x] 2026-12-19 · Updates ohne Ausfall (ADR-0038): `scripts/deploy.sh` baut unveränderliche Release-Images im Hintergrund, startet sie im freien Slot (blau/grün), migriert, prüft und schaltet den Proxy sanft um; Rollback mit `--rollback`; im Dev-Stack unter Dauerabfrage ohne eine einzige Fehlerantwort getestet
- [x] 2026-12-19 · Seite „Übersetzen“ (ADR-0039): erklärt den Übersetzungsserver und wie man mitmacht, mit Verweisen auf localize.drupal.org nur im Abschnitt „Direkt loslegen“; in Haupt- und Fußnavigation; Update legt sie auf bestehenden Seiten an.
- [x] 2026-12-19 · Drupal-Versionen (ADR-0040): Auswahl und Filter nur noch Drupal 12 und 11; ältere Werte als „Support beendet“ gekennzeichnet und nur bei bestehenden Fragen behalten.
- [x] 2026-12-19 · Dev-Umgebung: Ursache der wiederkehrenden 502-Fehler gefunden (zweiter Docker-Dienst in einer anderen WSL-Distro überschreibt die gemeinsamen Firewall-Regeln), im README unter „Fehlersuche“ beschrieben.
- [x] 2026-12-20 · Installationsanleitung Schritt für Schritt für Ubuntu und WSL: [docs/installation.md](docs/installation.md)
- [x] 2026-12-20 · Medienbibliothek mit Lightbox Colorbox (ADR-0080): `scripts/setup-mediathek.sh` liest vorhandene Bilder ein; Colorbox ist noch nicht für Drupal 12 freigegeben
- [x] 2026-12-21 · Einheitliche Verwaltung `/admin/dc` (`dc_admin`, ADR-0084): fünf Bereiche (Community, Inhalte, Medien, Darstellung, System) mit allen Werkzeugen, auch in der Navigation; Rundgänge im Aussehen von `dc_theme` und des Admin-Themes; `scripts/setup-admin-uebersicht.sh`
- [x] 2026-12-21 · Geführte Rundgänge mit dem Modul Tour (`dc_tours`, ADR-0083): 3 für Besucher, 3 für die Administration; Knopf „Rundgang“ im Theme, `?tour` an der Adresse; `scripts/setup-rundgaenge.sh`
- [x] 2026-12-21 · Rechte für Bild-Uploads im Forum: nur mit Abzeichen „Mitglied“ (Reputation ab 50) oder Recht `upload forum images`, Sperre auf der Upload-Adresse, Knopf für andere ausgeblendet (ADR-0082)
- [x] 2026-12-21 · Test: Bilder aus dem Forum in einem Objektspeicher (Garage, s3fs) mit Auslieferung über den Proxy, Entfernen der Ortsdaten und mobil optimierten Bildstilen (ADR-0081, `scripts/setup-objektspeicher.sh`); noch kein Anbieter gewählt, s3fs kann Drupal 12 nicht
- [x] 2026-12-21 · Bilder aus der Medienbibliothek lassen sich im Editor der Neuigkeiten einbetten, mobil optimiert (vier Breiten als WebP, `srcset`/`sizes`) und mit Lightbox (ADR-0080, Modul `dc_mediathek`)
- [x] 2026-12-21 · Metadaten (Ortsdaten, Kamera) werden aus neuen JPEG- und PNG-Dateien entfernt, nur die Drehung bleibt (ADR-0080, `dc_media`); Release-Images (PHP und nginx) mit den neuen Dateien gebaut und geprüft; eigene Tests für `dc_profile`; ADR-0079 wartet auf Antwort des bisherigen Betreibers
- [x] 2026-12-19 · Ausschreibungen (ADR-0042): Inhaltstyp mit Art, Version, Stack, Hoster, SSH, Panel, Budget und Kontakt, Seite `/ausschreibungen` und Liste in der rechten Spalte; Editor in Themefarben, Beitragsformulare im Frontend-Theme, Drupal-Tropfen im Logo.
- [x] 2026-12-19 · Code-Hervorhebung ohne Fremdbibliothek, Kategorieübersicht `/kategorien`, auffälliger Kopfbereich, Tabellen und Antwort-Aktionen (ADR-0043).
- [x] 2026-12-19 · Comment Mover (Antworten verschieben), eigene SVG-Grafiken für Kategorien und Kopfbereich (ADR-0044).
- [x] 2026-12-19 · Codesprache wie in Obsidian: ```php oder Sprache in der ersten Zeile des Codeblocks (ADR-0045).
- [x] 2026-12-19 · Umschalter für Modus und Farbschema (Dracula, Drupal e.V.), Kopfbereich ohne Überlappung (ADR-0046).
- [x] 2026-12-19 · Erfolge mit Stufen Bronze, Silber, Gold und Übersicht `/erfolge` (ADR-0047).
- [x] 2026-12-19 · Veranstaltungen: Inhaltstyp, Seite `/veranstaltungen` mit kommenden und vergangenen, Block (ADR-0048).
- [x] 2026-12-19 · Lösung durch Moderation, „gelöst“ ohne Antwort und „hilfreich“ (ADR-0049).
- [x] 2026-12-19 · Weitere Farbschemas, Kontrast, Schriftgröße, Dichte, Bewegung, Druckansicht, Kategoriekarten im Stil der Vorlage (ADR-0050).
- [x] 2026-12-19 · Abzeichen nach Discourse-Vorbild mit Gold/Silber/Bronze, eigenen Bildern, Verwaltung, drupal.org-Projekten (Bestätigung durch Moderation) und Mini-Profil am Autorennamen (ADR-0051, ersetzt ADR-0047).
- [x] 2026-12-19 · Handbuch mit Medienlinks (Laden erst auf Klick), eigenem Textformat mit Vollbild, Moderation vor Veröffentlichung, Prüfungs-Übersicht, Block „Inhalt hinzufügen“ und Projektfilter (ADR-0052).
- [x] 2026-12-19 · Übersetzer-Profil von localize.drupal.org mit Stufen und deutsche Termine von Drupical (ADR-0051 Nachtrag, ADR-0053).
- [x] 2026-12-19 · Einwilligungsmanager Klaro für fremde Medien im Handbuch (ohne Banner, Dienste standardmäßig aus), Better Embed bewusst nicht eingebaut (ADR-0054); fehlende Kategorien „Drupal Jobs“ und „Das Handbuch auf Drupal Center“ ergänzt.
- [x] 2026-12-19 · Drupal-12-Kompatibilität geprüft (Upgrade Status, Rector, Tests auf 12.0.1) und der eigene Code angepasst, Bericht mit offenen Punkten (ADR-0055); Link „Datenschutz-Einstellungen“ in der Fußzeile.
- [x] 2026-12-19 · Docker-Images auf PHP 8.5 (`drupal:11-php8.5-fpm-alpine`), alle Tests und Seiten geprüft (ADR-0055, Nachtrag).
- [x] 2026-12-19 · Handbuch-Beiträge in der Suche (Titel, Kurzfassung, Text; Entwürfe bleiben draußen), Update für bestehende Seiten, Kernel-Test (ADR-0030, Nachtrag).
- [x] 2026-12-19 · Datenschutzerklärung nach Klaro, Handbuch und Suche überarbeitet (Entwurf mit Platzhaltern), Update für bestehende Seiten (ADR-0056).
- [x] 2026-12-19 · Erklärung „Was ist ein ADR?“ in die README aufgenommen.
- [x] 2026-12-19 · Suche zeigt die Art des Treffers (Frage, FAQ, Handbuch) in der Trefferliste (ADR-0030, Nachtrag).
- [x] 2026-12-19 · Bestenliste `/bestenliste` (Gesamt, 30 und 7 Tage) aus der berechneten Reputation, im Profil ausblendbar; Userpoints und Gamification geprüft und nicht eingesetzt (ADR-0057).
- [x] 2026-12-19 · Benachrichtigungs-Glocke in der Kopfzeile (`dc_bell`) aus den Danse-Meldungen, Seite `/benachrichtigungen`, nichts zusätzlich gespeichert (ADR-0058).
- [x] 2026-12-19 · Glocke: Glückwunsch mit Grund und Bild bei neuen Abzeichen (automatisch und von der Moderation), Meldungen wenn eine Antwort angenommen oder hilfreich bewertet wurde, genauere Antwort-Texte (ADR-0058, Nachtrag).
- [x] 2026-12-19 · Theme `dc_eu` im Aussehen von drupal.de (themekit aus la_eu, Ubuntu selbst gehostet, `scripts/setup-theme-eu.sh`); Farbschema „Drupal EU“ wieder entfernt (ADR-0059).
- [x] 2026-12-19 · Glocke meldet neue Fragen in gefolgten Kategorien (mit Name, Kategorie, Titel und Einladung zu antworten); „Kategorie folgen“ und Profil-Schalter „Alle neuen Fragen“ (ADR-0058, Nachtrag).
- [x] 2026-12-19 · Comment Mover: `git` in der Bauphase des Release-Images, deutsche Beschriftungen (Ausschneiden, Einfügen, Zwischenablage), Test; Übersetzungen von localize.drupal.org (Kern und Module) einmalig eingecheckt, unsere `de.po` gewinnt (ADR-0060).
- [x] 2026-12-19 · Abzeichen: Sammelvergabe mit Suche und Filtern, Verleihen und Entziehen für viele Mitglieder und mehrere Abzeichen zugleich, Rückfrage, Mitgliederliste je Abzeichen (ADR-0061).
- [x] 2026-12-19 · Abzeichen im Verwaltungsmenü (Personen und Konfiguration) mit Schaltflächen auf der Personen-Seite; „Verwaltung“ und „Abzeichen vergeben“ im Konto-Menü der Kopfzeile für berechtigte Konten (ADR-0061, Nachtrag).
  - [x] 2026-12-19 · Neuigkeiten oben auf der Startseite: aktuelle Versionen, Sicherheitsmeldungen, Artikel der Redaktion (`dc_news`, ADR-0062); Systemanforderungen in `docs/systemanforderungen.md`
  - [x] 2026-12-19 · Synapse auf 1.167.1 aktualisiert, Verwaltung beschrieben (ADR-0063)
  - [x] 2026-12-19 · Eigene Chat-Oberfläche mit Anmeldung über Drupal Center, Knopf „Chat öffnen“ im Profil (ADR-0064)
  - [x] 2026-12-19 · Videos und Bild-Links in Fragen und Antworten (Laden erst nach Klick), Suche in eigener Zeile, Sicherheitsmeldungen und Einwilligungs-Fenster im Design (ADR-0065)
  - [x] 2026-12-19 · Verschlüsselte Sicherung mit Prüfskript (ADR-0066, docs/backup.md); offen: zweiter Speicherort, Ausfallmeldung
  - [x] 2026-12-19 · Mitglieder können ihr Konto selbst löschen, Beiträge bleiben bei „Anonym“, Matrix-Konto wird mitgelöscht (ADR-0067)
  - [x] 2026-12-19 · „Frage stellen“ mit Anleitung und vorausgefüllter Gliederung (ADR-0068)
  - [x] 2026-12-20 · Telegram-Hinweise (Opt-in) und Discord-Ankündigungen (`scripts/setup-messenger.sh`, ADR-0069); mit echten Zugängen noch nicht getestet
  - [x] 2026-12-20 · Profil mit „Über mich“ und eigener Website; „Autobiograf“ hängt an „Über mich“ (ADR-0016)
  - [x] 2026-12-20 · Abzeichen in den Farben von Drupal Deutschland (`scripts/generate-badges.py`, ADR-0051)
- [ ] 2026-12-19 · Anbindbare Messenger (ADR-0041, Vorschlag): Überblick über Matrix-Brücken und Einstufung nach Datenschutz; Entscheidung durch das Team offen, im Stack ist keine Brücke aktiv.
- [x] 2026-12-20 · „Inhalte hinzufügen“ gruppiert (Type Tray), „Erweitern“ mit Project Store (`scripts/setup-verwaltung.sh`, ADR-0070)
- [x] 2026-12-20 · Farbschema „Legacy“ im Stil des bisherigen drupalcenter.de (Menü „Design“, ADR-0071)
- [x] 2026-12-20 · Theme (Drupal Center oder Drupal EU) im Menü „Design“ wählbar (ADR-0072)
- [x] 2026-12-20 · „Übersetzen“: Knopf zum Übersetzungsserver vor dem Text, in Drupal EU mit Sechseck-Foto
- [x] 2026-12-20 · Farbschema „Drupal e.V.“ im Stil der Drupal Brand Guidelines, umkreistes Drupalicon als Logo (ADR-0073)
- [x] 2026-12-20 · Abzeichen mit eigenem Symbol neben der Glocke (ADR-0074), Bilder im Text der Neuigkeiten, Code-Hervorhebung mit highlight.js vom eigenen Server (ADR-0075)
- [x] 2026-12-20 · „Zu prüfen“ als Symbol, freiwilliges Profilbild mit user_menu_avatar (ADR-0076)
- [x] 2026-12-20 · Handbuch mit 25 Startbeiträgen (ADR-0077)
- [x] 2026-12-20 · Handbuch als Buch mit Inhaltsverzeichnis, Blättern und Teil zu Drupal 12 (ADR-0078)
- [x] 2026-12-20 · FAQ für Einsteiger: 13 Startfragen (ADR-0016)
- [ ] 2026-12-20 · Alte Datenbank von drupalcenter.de übernehmen (ADR-0079, Vorschlag): Zugriff, Erlaubnis und Umgang mit Konten offen
- [ ] Schritt 5: Backup/Restore, Monitoring, Produktions-Härtung, DSGVO-Dokumentation (VVT, Löschkonzept)
- [x] 2026-12-20 · README neu gestaltet, mit Bildern

</details>

## Offen

- **Update-Modul:** abgeschaltet (ADR-0021); Sicherheitsupdates per `composer audit`.
- **Browser-Test für SSO** fehlt als Repo-Test (aktuell nur manuell geprüft).
- **Domain:** derzeit Platzhalter `*.localhost`; vor Produktivstart festlegen (Matrix-`server_name` ist unveränderlich).

<details>
<summary>Teststand Schritt 2 und frühe Entscheidungen</summary>

### Teststand Schritt 2
Im Lauf geprüft (Sandbox-Docker): alle Dienste `healthy`, Drupal-Installation (minimal) und HTTP 200 über nginx, DB/Redis/Web ohne Internetzugang, Redis verlangt Auth, `php`→`synapse` über `bridge-matrix` erreichbar, Synapse `healthy` mit abgeschalteter Föderation.
**Nicht geprüft:** `phpredis`-Build und der Redis-Cache-Zweig (in der Sandbox ist der Alpine-Mirror gesperrt, getestet mit `INSTALL_PHPREDIS=0`); Caddy-TLS mit echter Domain; Backup/Restore. Bitte lokal mit `INSTALL_PHPREDIS=1` bauen und `drush en redis` prüfen.

### Entscheidungen aus Schritt 1
Alle Fragen aus Schritt 1 sind beantwortet und in [ADR-0008](docs/adr/0008-projektentscheidungen-schritt-1.md) festgehalten: MariaDB, Drupal-Theme (SDC), Föderation dauerhaft aus, SSO mit Drupal als IdP, Single-Host Compose, Drupal 11 vanilla + Recipes, keine Migration, Ziel ≈ 1.000 Nutzer.

</details>

## Lizenz

[GPL-3.0](LICENSE)
