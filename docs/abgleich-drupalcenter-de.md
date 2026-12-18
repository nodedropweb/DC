# Abgleich: drupalcenter.de (Bestand) ↔ DC (Relaunch)

Stand: 2026-12-17 · Quelle: Sichtung der Live-Seite (öffentlich und eingeloggt, nur lesend) und des laufenden Dev-Stacks (`drush pm:list`, `config:get`).
Zahlen der Live-Seite sind aus der Forenübersicht summiert (Themen/Beiträge je Forum).

## Was der Bestand hat

| Bereich | drupalcenter.de |
|---|---|
| Navigation | Home (News), Handbuch & FAQ, Forum, Übersetzungsserver (extern), Suche |
| Forum | 15 Foren in 5 Gruppen, teils verschachtelt (Module → Views, Modul-Entwicklung, Modulsuche); ≈ 51.300 Themen, ≈ 242.300 Beiträge |
| Themen-Formular | Titel, Forum, **Drupal-Version**, Text (Filtered HTML/Textile), **Beitrag merken**, **Dateianhang** |
| Inhaltstypen | Forenthema, News, Handbuch/Book page, Kochbuch, FAQ, Showroom, Bild, Drupalchannel-Podcast, Webform |
| Nutzer | Registrierung, Passwort-Reset, Signatur, Benutzerbild, **Userpoints** („Meine Punkte“, „User nach Punkten“), Lesezeichen, „Meine Beiträge“, persönliches Kontaktformular, Benutzerliste |
| Startseiten-Blöcke | Aktive Forenthemen, Neueste Kommentare, nächste Events, Drupal Jobs, neu im Handbuch, Statistik, „Benutzer online“ |
| Statische Seiten | Infos, Showcase, Team, Verhaltensregeln, Impressum & Datenschutz, Kontakt |
| Sonstiges | RSS (News, Planet), Drupal Planet (Aggregator), Cookie-Hinweis, Titel-Präfixe `[gelöst]`/`[erledigt]` |

## Was DC schon hat (und der Bestand nicht)
Up-/Downvotes, akzeptierte Antwort, berechnete Reputation und Badges, Dunkelmodus, Matrix-Benachrichtigungen (Opt-in), SSO Drupal → Matrix, Datenschutzdokumentation, WYSIWYG (CKEditor 5), Docker-Stack mit Netzsegmentierung.

## Was in DC fehlt

Geprüft im laufenden Stack: aktive Module `block, ckeditor5, comment, dblog, editor, field, file, filter, image, language, link, locale, node, options, path, serialization, taxonomy, text, user` + `votingapi, simple_oauth, danse, push_framework, advancedqueue` + `dc_*`. Kein `search`, `book`, `contact`, `aggregator`, `flag`, `webform`. `user.settings:register = admin_only`, Mail-Interface `php_mail`.

### Hoch (ohne das ist kein Betrieb möglich)
1. **Registrierung und Passwort-Reset:** *Im Dev-Stack erledigt* ([ADR-0028](adr/0028-registrierung-und-mailversand.md)): Modul `smtp`, Mailpit, `scripts/setup-mail.sh`, Registrierung per Freigabe. Offen: Produktions-SMTP samt AVV und Secret-Anbindung, deutsche Mailtexte, Spam-Schutz (Punkt 5), Datenschutzdokumentation ergänzen.
2. **Suche:** *Erledigt im Dev-Stack* ([ADR-0030](adr/0030-volltextsuche.md)): `/suche` mit Search API und Datenbank-Backend (das Kernmodul `search` ist seit Drupal 11.4 veraltet). Offen: Filter nach Kategorie, Vorschläge beim Tippen, Solr erst nach Messung mit dem Altbestand.
3. **Foren/Kategorien:** *Erledigt im Dev-Stack* ([ADR-0032](adr/0032-foren-kategorien.md)): 14 Kategorien in einem Baum (Module → Views, Modul-Entwicklung, Modulsuche; Community → Marketing, Diskussionen rund ums Drupalcenter). Offen: Drupal Jobs als eigener Bereich (im Bestand kein Unterforum), Forum zum Benutzerhandbuch (erst mit Handbuch), Weiterleitung alter Forenadressen, Mehrfachzuordnung beim Import.
4. **Altbestand:** Kein Zugriff auf die Datenbank von drupalcenter.de, daher nur Archiv-Import aus den öffentlichen Seiten ohne Nutzer, Punkte und Konten ([ADR-0027](adr/0027-altbestand-archiv-import.md)). Abruf mit 10 s Abstand (`robots.txt`), etwa 6 bis 10 Tage; vorher Erlaubnis des Teams und Datenschutzprüfung klären. Alte URLs (`/node/NNNNN`) per 301 erhalten.
5. **Moderation und Spam-Schutz:** *Teilweise erledigt* ([ADR-0029](adr/0029-spamschutz-und-moderation.md)): Honeypot und Rolle „Moderation“ im Dev-Stack. Offen: Meldefunktion, Konten sperren (nur mit `administer users` möglich), Vorab-Moderation für Erstbeiträge, Rate-Limits, Datenschutzdokumentation (Honeypot speichert kurzzeitig IP-Adressen).

### Mittel
6. **Drupal-Version** am Forenthema: *Erledigt im Dev-Stack* ([ADR-0033](adr/0033-drupal-version.md)): optionales Feld, Marke in der Liste, Filterleiste. Offen: Version in der Suche, Block „Forenthemen mit Version“ (mit den Startseiten-Blöcken), Zuordnung beim Import.
7. **Dateianhänge** an Themen und Antworten (Upload-Regeln, Virenscan, Datenschutz).
8. **Handbuch/Kochbuch/Book**, News (Startseite, RSS), Showroom, Podcast, Planet-Aggregator.
9. **Statische Seiten:** *Gerüst erledigt im Dev-Stack* ([ADR-0034](adr/0034-feste-seiten.md)): Impressum, Datenschutz, Kontakt, Team, Verhaltensregeln, Infos mit Fußzeile. **Offen: die Inhalte** (Betreiber, Anschrift, Hoster, Fristen, Teammitglieder mit Einwilligung) und die rechtliche Prüfung; `scripts/check-pflichtseiten.sh` zeigt den Stand. Showcase und News sind eigene Punkte.
10. **Nutzerfunktionen:** Lesezeichen („Beitrag merken“), „Meine Beiträge“, Benutzerliste, Rangliste, Signatur, Benutzerbild, persönliches Kontaktformular. Userpoints → Reputation: Abbildung oder Übernahme der Punkte klären.
11. **Startseiten-Blöcke:** Aktive Themen, Neueste Kommentare, Events, Jobs, Statistik.
12. **Usergroups-Liste** (Bestand: `/links`, Abschnitt „Deutschsprachige Drupal-Usergroups“): *Erledigt im Dev-Stack* ([ADR-0031](adr/0031-usergroups.md)): Seite `/usergroups`, redaktionell pflegbar; aktuelle Quelle ist drupal.org „Find an event to attend“. Offen: Aktivität der übernommenen älteren Gruppen bestätigen, weitere Abschnitte der Seite `/links`.

### Niedrig / später
12. Cookie-Hinweis (DC setzt nur technisch notwendige Cookies, ggf. nicht nötig; rechtlich prüfen).
13. Backup/Restore, Monitoring, Produktionshärtung (Schritt 5), Element-Client und Push prüfen, eigenes Basistheme statt Stable 9.

## Befunde beim Aufsetzen unter WSL (Docker, Dev)
- Das Projekt muss `dc` heißen (`docker compose -p dc …`), weil `cron` das Image `dc-php` nutzt; vorher `docker compose -p dc build php`, sonst schlägt der Pull fehl.
- Für Matrix im Dev-Stack immer `-f compose.yaml -f compose.dev.yaml --profile matrix` verwenden, sonst vertraut Synapse der Caddy-CA nicht (Fehlerbild: „Timeout“ beim OIDC-Start).
- Synapse hing nach `stop`/`start` in einer Neustartschleife (`rm: cannot remove '/run/synapse/templates/_base.html'`), weil `cap_drop: ALL` dem Startskript das Löschen 991-eigener Dateien verbot. **Behoben** in `docker/synapse/render-config.sh`: Die Vorlagen bleiben root-eigen und sind nur lesbar (`chmod` statt `chown`). Getestet: Erststart, `stop`/`start` und `restart` bleiben `healthy`.
- `drupal/` muss UID 82 (`www-data`) gehören, sonst kann `composer install` `vendor/` nicht anlegen.
- Unter Windows/WSL (Mirrored Mode) blockt die Hyper-V-Firewall eingehende Verbindungen aus dem Host, bis eine Regel für die Ports 80/443 angelegt ist. Die Distro läuft nur, solange ein WSL-Prozess offen ist.
