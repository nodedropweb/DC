# Architecture Decision Records

Kurze Entscheidungsprotokolle (ADR = *Architecture Decision Record*; Format: Kontext · Entscheidung · Folgen). Was das ist und wann man eines schreibt, steht im Abschnitt „Was ist ein ADR?“ der Haupt-README. Status: `vorgeschlagen`, `akzeptiert`, `ersetzt`.
Neue ADR: nächste Nummer vergeben, Datei `NNNN-titel.md`, hier eintragen.

| Nr. | Titel | Status |
|---|---|---|
| [0001](0001-adr-verwenden.md) | ADRs verwenden | akzeptiert |
| [0002](0002-modulares-compose.md) | Modulare Compose-Struktur via `include` | vorgeschlagen |
| [0003](0003-netzwerksegmentierung.md) | Netzwerksegmentierung | vorgeschlagen |
| [0004](0004-getrennte-datenbanken-matrix-profil.md) | Getrennte Datenbanken (MariaDB/PostgreSQL), Matrix als Profil | akzeptiert |
| [0005](0005-secrets-als-dateien.md) | Secrets als Dateien | vorgeschlagen |
| [0006](0006-privacy-defaults-synapse-redis.md) | Privacy-Defaults für Synapse und Redis | vorgeschlagen |
| [0007](0007-reverse-proxy-caddy.md) | Caddy als Reverse-Proxy | vorgeschlagen |
| [0008](0008-projektentscheidungen-schritt-1.md) | Projektentscheidungen aus der Klärungsrunde | akzeptiert |
| [0009](0009-drupal-codebase-layout.md) | Drupal-Codebase-Layout und Settings aus Secrets | akzeptiert |
| [0010](0010-sso-drupal-als-oidc-provider.md) | SSO: Drupal (simple_oauth) als OIDC-Provider | akzeptiert |
| [0011](0011-nonce-modul-dc-oidc.md) | Eigenes Modul `dc_oidc` ergänzt den OIDC-nonce | akzeptiert |
| [0012](0012-matrix-benachrichtigungen.md) | Matrix-Benachrichtigungen (Danse, Push Framework, eigener Kanal) | akzeptiert |
| [0013](0013-teststrategie.md) | Teststrategie (Unit + Kernel, SQLite) | akzeptiert |
| [0014](0014-community-votes-reputation.md) | Community: Votes, akzeptierte Antworten, Reputation (Voting API) | akzeptiert |
| [0015](0015-sdc-theme.md) | Frontend: SDC-Theme `dc_theme` mit Vote-Komponente | akzeptiert |
| [0016](0016-faq-und-profil.md) | FAQ als Inhaltstyp, freiwillige Profilangaben | akzeptiert |
| [0017](0017-badges-und-reputation-im-profil.md) | Badges und Reputationsanzeige im Profil | akzeptiert |
| [0018](0018-theme-design.md) | Visuelles Design des Themes (Discourse-artig, datensparsam) | akzeptiert |
| [0019](0019-forum-kategorien-fragen.md) | Forum: Kategorien, Fragen, Antworten, Themenliste, Dunkel als Standard | akzeptiert |
| [0020](0020-deutsche-oberflaeche.md) | Deutsche Oberfläche mit mitgelieferten Übersetzungen (offline) | akzeptiert |
| [0021](0021-docker-lauf-befunde.md) | Docker-Lauf: Befunde (Update-Feeds aus, obsolete Kernteile) | akzeptiert |
| [0022](0022-matrix-ende-zu-ende.md) | Matrix-Ende-zu-Ende: SSO-Berechtigung, automatisches Folgen, Kommentartyp | akzeptiert |
| [0023](0023-datenschutzdokumentation.md) | Datenschutzdokumentation und Korrekturen (Kommentar-IP, Zugriffslog, Stimmen, Export) | akzeptiert |
| [0024](0024-matrix-loeschung-und-aufbewahrung.md) | Matrix-Kontolöschung, Aufbewahrungsfristen, Token-Laufzeiten, keine Fremdserver im SSO | akzeptiert |
| [0025](0025-barrierefreiheit.md) | Barrierefreiheit: axe-Prüfung und Korrekturen | akzeptiert |
| [0026](0026-faq-wysiwyg.md) | WYSIWYG-Editor (CKEditor 5) für die FAQ | akzeptiert |
| [0027](0027-altbestand-archiv-import.md) | Altbestand drupalcenter.de: Archiv-Import nur aus öffentlichen Seiten, ohne Nutzer | akzeptiert (Einzelheiten offen) |
| [0028](0028-registrierung-und-mailversand.md) | Registrierung, Passwort-Reset und Mailversand (smtp, Mailpit im Dev-Stack) | akzeptiert (Dev), Produktion offen |
| [0029](0029-spamschutz-und-moderation.md) | Spam-Schutz (Honeypot) und Rolle „Moderation“ | akzeptiert (Dev), Teile offen |
| [0030](0030-volltextsuche.md) | Volltextsuche mit Search API und Datenbank-Backend (Kern-Search ist veraltet) | akzeptiert (Dev), Ausbau offen |
| [0031](0031-usergroups.md) | Liste der Drupal-Usergroups (Seite /usergroups, redaktionell gepflegt) | akzeptiert (Dev), Pflege offen |
| [0032](0032-foren-kategorien.md) | Foren-Kategorien als Baum (14 Kategorien, Abgleich mit drupalcenter.de) | akzeptiert (Dev), Feinschliff offen |
| [0033](0033-drupal-version.md) | Drupal-Version an der Frage, Filter in der Themenliste | akzeptiert (Dev), Feinschliff offen |
| [0034](0034-feste-seiten.md) | Feste Seiten (Impressum, Datenschutz, Kontakt, Team, Verhaltensregeln, Infos), Platzhalter und Prüfung vor dem Livegang | akzeptiert (Dev), Inhalte offen |
| [0035](0035-modernes-erscheinungsbild.md) | Modernes Erscheinungsbild im Dracula-Stil (löst die Farben aus ADR-0018 ab) | akzeptiert (Dev) |
| [0036](0036-kopfbereich-und-navigation.md) | Kopfbereich der Fragenliste, Hauptnavigation und Zweitnavigation | akzeptiert (Dev) |
| [0037](0037-usergroups-raster-liste-logos.md) | Usergroups als Raster oder Liste, mit Logos | akzeptiert (Dev) |
| [0038](0038-updates-ohne-ausfall.md) | Updates ohne Ausfall: Release-Images, Blau-Grün-Slots, sanftes Umschalten im Proxy | akzeptiert (Dev getestet) |
| [0039](0039-seite-uebersetzungsserver.md) | Seite zum Übersetzungsserver statt bloßem Link | akzeptiert (Dev) |
| [0040](0040-nur-unterstuetzte-drupal-versionen.md) | Im Forum nur Drupal 11, 12 und neuer | akzeptiert (Dev) |
| [0041](0041-anbindbare-messenger.md) | Anbindbare Messenger (Matrix-Brücken): Überblick, Einstufung, Voraussetzungen | vorgeschlagen |
| [0042](0042-ausschreibungen-editor-formulare.md) | Ausschreibungen, Editor in Themefarben, Formulare im Frontend-Theme, Logo mit Tropfen | akzeptiert (Dev) |
| [0043](0043-code-hervorhebung-kategorien-kopfbereich.md) | Code-Hervorhebung, Kategorieübersicht, Kopfbereich, Tabellen, Antwort-Aktionen | akzeptiert (Dev) |
| [0044](0044-comment-mover-und-grafiken.md) | Comment Mover für die Moderation, eigene Grafiken für Kategorien und Kopfbereich | akzeptiert (Dev) |
| [0045](0045-codesprache-wie-in-obsidian.md) | Codesprache wie in Obsidian (```php) | akzeptiert (Dev) |
| [0046](0046-farbschemas-und-kopfbereich.md) | Farbschema und Modus wählbar, Kopfbereich ohne Überlappung | akzeptiert (Dev) |
| [0047](0047-erfolge-mit-stufen.md) | Erfolge mit drei Stufen (Bronze, Silber, Gold) | akzeptiert (Dev) |
| [0048](0048-veranstaltungen.md) | Veranstaltungen als eigener Inhaltstyp | akzeptiert (Dev) |
| [0049](0049-loesung-gelost-und-hilfreich.md) | Lösung, „gelöst“ und „hilfreich“ mit Moderation | akzeptiert (Dev) |
| [0050](0050-darstellung-farbschemas-und-einstellungen.md) | Weitere Farbschemas, Darstellungsoptionen und Druckansicht | akzeptiert (Dev) |
| [0051](0051-abzeichen-nach-discourse-vorbild.md) | Abzeichen nach Discourse-Vorbild, drupal.org-Angaben, Mini-Profil | akzeptiert (Dev) |
| [0052](0052-handbuch-pruefungen-und-beitragen.md) | Handbuch mit Medienlinks, Prüfungen und „Inhalt hinzufügen“ | akzeptiert (Dev) |
| [0053](0053-termine-von-drupical.md) | Deutsche Termine von Drupical übernehmen | akzeptiert (Dev) |
| [0054](0054-einwilligung-fuer-fremde-medien-mit-klaro.md) | Einwilligung für fremde Medien mit Klaro, ohne Better Embed | akzeptiert (Dev) |
| [0055](0055-drupal-12-kompatibilitaet.md) | Kompatibilität mit Drupal 12 (und 11.5) | akzeptiert (Dev) |
| [0056](0056-datenschutzerklaerung-nach-klaro.md) | Datenschutzerklärung nach Klaro, Handbuch und Suche | akzeptiert (Dev) |
| [0057](0057-bestenliste-ohne-userpoints.md) | Bestenliste aus der berechneten Reputation, ohne Userpoints und Gamification | akzeptiert (Dev) |
| [0058](0058-benachrichtigungs-glocke.md) | Benachrichtigungs-Glocke aus den Danse-Meldungen | akzeptiert (Dev) |
| [0059](0059-theme-dc-eu.md) | Theme dc_eu im Aussehen von drupal.de (themekit aus la_eu) | akzeptiert (Dev) |
| [0060](0060-comment-mover-release-und-deutsch.md) | Comment Mover im Release-Image (git in der Bauphase) und auf Deutsch | akzeptiert (Dev) |
| [0061](0061-abzeichen-sammelvergabe.md) | Abzeichen an viele Mitglieder auf einmal verleihen und entziehen (ohne VBO) | akzeptiert (Dev) |
| [0062](0062-neuigkeiten-versionen-sicherheit.md) | Neuigkeiten, Versionen und Sicherheitsmeldungen | akzeptiert |
| [0063](0063-synapse-aktuell-und-verwaltung.md) | Synapse aktuell halten und verwalten | akzeptiert |
| [0064](0064-eigene-chat-oberflaeche.md) | Eigene Chat-Oberfläche (Element Web) | akzeptiert |
| [0065](0065-externe-medien-in-beitraegen.md) | Externe Videos und Bilder in Fragen und Antworten | akzeptiert |
| [0066](0066-backup.md) | Verschlüsselte Sicherung | akzeptiert |
| [0067](0067-selbst-austritt.md) | Mitglieder löschen ihr Konto selbst | akzeptiert |
| [0068](0068-anleitung-beim-fragen.md) | Anleitung beim Stellen einer Frage | akzeptiert |
| [0069](0069-telegram-und-discord.md) | Telegram-Hinweise und Discord-Ankündigungen | akzeptiert (Dev) |
| [0070](0070-type-tray-und-project-store.md) | Type Tray und Project Store | akzeptiert (Dev) |
| [0071](0071-farbschema-legacy.md) | Farbschema „Legacy“ | akzeptiert (Dev) |
| [0072](0072-theme-wahl.md) | Theme im Menü „Design“ wählbar | akzeptiert (Dev) |
| [0073](0073-drupalde-brand.md) | „Drupal e.V.“ im Stil der Brand Guidelines | akzeptiert (Dev) |
| [0074](0074-abzeichen-eigener-strom.md) | Abzeichen als eigener Strom neben der Glocke | akzeptiert (Dev) |
| [0075](0075-highlight-js.md) | highlight.js über das Modul highlight_js, vom eigenen Server | akzeptiert (Dev) |
| [0076](0076-profilbild.md) | Freiwilliges Profilbild mit user_menu_avatar | akzeptiert (Dev) |
| [0079](0079-alte-datenbank-uebernehmen.md) | Alte Datenbank von drupalcenter.de übernehmen | vorgeschlagen |
| [0080](0080-medienbibliothek.md) | Medienbibliothek für lokale Bilder, Lightbox mit Colorbox | akzeptiert (Dev) |
| [0081](0081-objektspeicher-fuer-forenbilder.md) | Objektspeicher für Bilder aus dem Forum (Test mit Garage und s3fs) | Test |
| [0082](0082-rechte-fuer-bilder-im-forum.md) | Rechte für Bild-Uploads im Forum (Abzeichen „Mitglied“) | akzeptiert (Dev) |
| [0083](0083-rundgaenge-mit-dem-tour-modul.md) | Geführte Rundgänge für Besucher und Administration (Modul Tour) | akzeptiert (Dev) |
| [0084](0084-einheitliche-verwaltung.md) | Einheitlicher Einstieg in die Verwaltung unter „Drupal Center“ | akzeptiert (Dev) |
