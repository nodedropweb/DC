# Bericht: Kompatibilität mit Drupal 12

Stand: 2026-12-19 · geprüft gegen Drupal 12.0.1 (PHP 8.5, PHPUnit 12) und Drupal 11.5.1 (PHP 8.3). Entscheidung dazu: [ADR-0055](adr/0055-drupal-12-kompatibilitaet.md).

## Kurzfassung

- **Unser eigener Code ist für Drupal 12 bereit.** Alle 13 Module und das Theme sind von Upgrade Status ohne Fehler und ohne Warnung zu Drupal 12 durchgelaufen (ein Hinweis zum Drush-Befehl bleibt, siehe unten). Drupal Rector findet für Drupal 12 nichts mehr zu ändern.
- **Alle Tests laufen unter Drupal 12.0.1 und Drupal 11.5.1**, außer den OIDC-Tests unter Drupal 12 (blockiert durch ein fremdes Modul, siehe „Was noch fehlt“).
- **Eine frische Drupal-12-Instanz mit allen eigenen Modulen und dem Theme startet.** Alle geprüften Seiten antworten mit 200, das Fehlerprotokoll bleibt leer.
- **Nicht bereit sind fremde Module:** `simple_oauth` (samt `consumers`), `votingapi`, `ckeditor5_fullscreen`, `colorbox`, `s3fs` (nur im Test, ADR-0081), `honeypot`, `comment_mover`, `matrix_api` (aktuelle Version) und `redis` (stabile Version) haben noch keine Drupal-12-Version. Dazu kommt Drush 13: Für Drupal 12 gibt es nur `14.x-dev`. Das ist die Hauptlücke, und sie liegt außerhalb unseres Codes.
- Drupal 12 braucht **PHP 8.5**. Unser Dev-Stack und die Docker-Images laufen seit dem 2026-12-19 darauf.

## Werkzeuge und Vorgehen

Alles lief in getrennten Kopien (`/root/d12` im WSL), der Dev-Stack blieb unberührt, bis die Korrekturen feststanden.

| Werkzeug | Version | Wofür |
|---|---|---|
| Upgrade Status (`drupal/upgrade_status`) | 5.1.0 | Prüfung auf Drupal 12 (Fehler, Info-Dateien, Veraltetes) |
| PHPStan, phpstan-drupal, phpstan-deprecation-rules | 2.4.0, 2.5.0, 2.0.7 | Von Upgrade Status benutzt |
| Drupal Rector (`palantirnet/drupal-rector`) | 1.3 | Rector-Satz „Drupal 12.0“ und „nach installiertem Core“, Probelauf |
| Drupal 12.0.1 mit `core-dev` | 12.0.1 | Echte Tests, echte Instanz (SQLite) |

Hinweis: Drupal 12.0.0 ist wegen SA-CORE-2026-020 für Composer gesperrt, es gilt mindestens 12.0.1.

## Was wir geändert haben

| Befund | Änderung | Gilt auch für Drupal 11 |
|---|---|---|
| `core_version_requirement` zu eng (`^11.3`, `^11`) in 13 Modulen und im Theme | Jetzt `^11.5 \|\| ^12` | ja (11.5 ist die Dev-Version, ersetzte APIs gibt es ab 11.4/11.5) |
| Theme `dc_theme` hatte `base theme: stable9`, das es in Drupal 12 nicht mehr gibt (Theme ließ sich nicht installieren) | `base theme: false`. Die Startseite sieht im Dunkel-Design unverändert aus | ja |
| `$node->original` ist in Drupal 12 weg (`dc_handbook`: Änderungen von Mitgliedern gingen ohne Prüfung durch, ein Test schlug fehl) | `$node->getOriginal()` | ja (ab 11.2) |
| `\PDO::FETCH_ASSOC` in `dc_forum/src/Topics.php` | `FetchAs::Associative` | ja (ab 11.2) |
| PHPUnit 12 kennt keine Kommentar-Annotationen (`@group`, `@coversDefaultClass`) mehr, und Kernel-Tests brauchen `#[RunTestsInSeparateProcesses]` | Auf Attribute umgestellt in 22 Testdateien | ja (PHPUnit 11 versteht beides) |
| `user_role_grant_permissions()` (in `.install` und Tests) | `Role::load(…)?->grantPermissions(…)->save()` | ja |
| `CommentItemInterface::OPEN` | `CommentingStatus::Open->value` | ja (ab 11.4) |
| `check_markup()` in Tests (3), `field_purge_batch()` (1), `LOCALE_CUSTOMIZED` (1) | Renderer mit `processed_text`, `FieldPurger::purgeBatch()`, `LocaleDefaultOptions::CUSTOMIZED` | ja |
| `$again = dc_handbook_configure_klaro();` (Funktion ohne Rückgabewert) | Zuweisung entfernt | ja |

## Testergebnisse

| Modul | Drupal 11.5.1 | Drupal 12.0.1 |
|---|---|---|
| dc_community | 45 Tests, ok | 45, ok |
| dc_de | 2, ok | 2, ok |
| dc_events | 12, ok | 12, ok |
| dc_faq | 6, ok | 6, ok |
| dc_forum | 44, ok | 44, ok |
| dc_handbook | 12, ok | 12, ok |
| dc_oidc | 7, ok | **2 von 7 blockiert** (siehe unten) |
| dc_pages | 11, ok | 11, ok |
| dc_pf_matrix | 22, ok | 22, ok |
| dc_tenders | 8, ok | 8, ok |
| dc_usergroups | 12, ok | 12, ok |
| dc_search | 3, ok | 3, ok |
| dc_profile | 3, ok | nicht erneut geprüft |

Unter Drupal 12 liefen `votingapi`, `ckeditor5_fullscreen` und `simple_oauth` nur über eine **Test-Kopie mit angepasster Info-Datei** (`^12` ergänzt). Das zeigt, dass sie praktisch funktionieren, ersetzt aber keine offizielle Freigabe.

Drupal-12-Instanz: Installation (Minimalprofil, SQLite), alle 12 Module aktiviert (ohne `dc_oidc`), Theme installiert, `/`, `/fragen`, `/kategorien`, `/handbuch`, `/veranstaltungen`, `/ausschreibungen`, `/faq`, `/usergroups`, `/suche` und `/user/login` liefern 200, keine Fehler im Protokoll.

## Was für Drupal 12 noch fehlt

### Fremde Module (Composer löst Drupal 12 derzeit nicht auf)

| Modul | Stand | Quelle des Fehlens | Drupal-12-Arbeit |
|---|---|---|---|
| `drupal/simple_oauth` 6.1.5 (`dc_oidc`) | `^10.3 \|\| ^11` | Fehler beim Laden von `consumers`: `ConsumerListBuilder::getOperations()` passt nicht zur neuen Signatur im Core | [#3603030](https://git.drupalcode.org/project/simple_oauth/-/work_items/3603030) (automatische Korrekturen), [#3611031](https://git.drupalcode.org/project/simple_oauth/-/work_items/3611031) |
| `drupal/consumers` | wie oben | Fehler siehe oben | im Projekt von `consumers` nicht geprüft |
| `drupal/votingapi` 4.0.0-alpha | `^10.3 \|\| ^11` | | [#3604908](https://git.drupalcode.org/project/votingapi/-/work_items/3604908) |
| `drupal/ckeditor5_fullscreen` 1.0.0 | `^10 \|\| ^11` | | [#3576749](https://git.drupalcode.org/project/ckeditor5_fullscreen/-/work_items/3576749) |
| `drupal/colorbox` 2.2.1 | `^10.2 \|\| ^11` | | [#3594894](https://git.drupalcode.org/project/colorbox/-/work_items/3594894) |
| `drupal/s3fs` 3.13.0 | `>=11.4.3 < 11.6` (kein Drupal 12) | | noch kein Ticket gesucht (ADR-0081) |
| `drupal/tour` 3.0.1 | `^11.3 \|\| ^12` (bereit für Drupal 12) | | ADR-0083 |
| `drupal/honeypot` 2.2.2 | `^10.3 \|\| ^11` | | [#3598930](https://git.drupalcode.org/project/honeypot/-/work_items/3598930) |
| `drupal/comment_mover` 2.0.x-dev | nur `^9 \|\| ^10` freigegeben | | [#3594950](https://git.drupalcode.org/project/comment_mover/-/work_items/3594950) |
| `drupal/matrix_api` 2.0.6 | `^8` bis `^11` | `3.0.0-beta4` unterstützt `^11.1 \|\| ^12` | Wechsel auf 3.x prüfen (wird vom eigenen Code nicht benutzt) |
| `drupal/redis` 1.11.0 | keine Drupal-12-Angabe | `2.0.0-beta1` unterstützt Drupal 12 | Wechsel auf 2.x, wenn stabil |
| `drush/drush` 13.8 | verträgt Symfony 8 nicht | Core 12 verlangt `symfony/yaml` ~8.2 | `14.x-dev` funktioniert (geprüft, Drush meldet sich mit „14.x-dev“), nur ohne stabile Version |

Schon Drupal-12-fähig: `search_api` 1.44, `smtp` 1.6, `danse` 2.3.8, `push_framework` 2.3.8 und `klaro` (ab `3.2.0-rc2`; die jetzt eingesetzte 3.1.2 noch nicht).

### Eigener Code und Betrieb

1. ~~**PHP 8.5** im Dev-Stack und in den Docker-Images~~ erledigt (ADR-0055, Nachtrag): Images laufen auf `drupal:11-php8.5-fpm-alpine`. Offen bleibt der Wechsel auf `drupal:12-php8.5-fpm-alpine`. Das Basis-Image `drupal:12-php8.5-…` muss geprüft werden. Die Testumgebung dafür (`php:8.5-cli-alpine`) funktioniert mit allen verwendeten Erweiterungen (`gd`, `pdo_mysql`, `pdo_sqlite`, `intl`, `zip`, `bcmath`, `opcache`); `phpredis` mit PHP 8.5 wurde nicht geprüft.
2. **Composer-Anhebung** (`core-recommended`, `core-composer-scaffold`, `core-project-message`, `core-recipe-unpack` auf `^12.0`, `drush` auf 14, dazu `core-dev ^12` für Tests). In der Testkopie erprobt, in der Haupt-`composer.json` noch nicht geändert, weil die fremden Module oben es verhindern.
3. **Drush-Befehl `dc:user-export`**: Upgrade Status rät, ihn auf die neue Konsole von Drupal 12 (`vendor/bin/dr`) umzustellen. Mit Drush 14 läuft er unverändert, deshalb zählt das nicht als Blocker. Das Umstellen bleibt eine Aufgabe für später.
4. **Nach Drupal 12, Drupal 13:** Code in `dc_theme.theme` ist seit 11.5 veraltet; die Hooks sollen in Klassen mit `#[Hook]` umziehen (Upgrade Status, „After Drupal 12“). Rector wollte außerdem `FencedCode::tips($long = FALSE)` auf `tips()` kürzen. Das haben wir nicht übernommen: Die Core-Filter in Drupal 12 benutzen dieselbe Schreibweise.
5. **Prüflücken:** `dc_profile` hat seit 2026-12-21 eigene Kernel-Tests (3), unter Drupal 12 noch nicht gelaufen, und sein `core_version_requirement` erlaubte bis dahin nur Drupal 11. Die Oberfläche wurde unter Drupal 12 im Browser durchgegangen (siehe unten), aber nur mit dem Konto 1 und mit wenig Inhalt; Rollen, Rechte und Abläufe wie Moderation oder Abzeichen wurden dort nicht durchgespielt.
6. **Konfiguration der Instanz:** Die Drupal-12-Instanz war eine neue Installation, kein Update einer bestehenden Dev-Datenbank. Ein Aktualisierungstest (`updatedb` über die vorhandene MariaDB-Datenbank) steht aus.

## Empfohlene Reihenfolge

1. Diese Änderungen (Code und Tests) einspielen; sie laufen unter 11.5 und 12.
2. Für `simple_oauth`/`consumers`, `votingapi`, `ckeditor5_fullscreen`, `honeypot`, `comment_mover` regelmäßig die verlinkten Tickets und `composer why-not drupal/core 12.0.1` ansehen; ein Release mit `^12` abwarten.
3. Sobald die fremden Module freigegeben sind: Docker-Images auf PHP 8.5, Composer-Anhebung, `updatedb` auf einer Kopie der Dev-Datenbank, dann Browser-Durchlauf.

## Browser-Durchlauf unter Drupal 12.0.1 (2026-12-19)

Eine neue Drupal-12-Instanz (SQLite, PHP 8.5, Klaro 3.2.0-rc2, alle Module außer `dc_oidc`) mit je einer Frage und einem Handbuch-Beitrag, geöffnet im eingebauten Browser, erst als Gast, dann als Konto 1.

- **Aussehen:** Das Theme sieht ohne `stable9` wie unter Drupal 11 aus (Startseite im Dunkel-Design verglichen).
- **Seiten als Gast:** 17 Seiten (Startseite, Kategorien, Frage, Handbuch, Veranstaltungen in Raster und Liste, Ausschreibungen, FAQ, Usergroups, Suche, Abzeichen, Anmeldung, Impressum, Datenschutz) antworten mit 200 und ohne PHP-Fehler. `/user/register` liefert erwartungsgemäß 403.
- **Seiten als Konto 1:** 22 Seiten antworten mit 200 und ohne PHP-Fehler: Formulare für Frage, Handbuch, Veranstaltung und Ausschreibung, Bearbeiten, Prüfungen, Abzeichen und Projekte, Klaro-Einstellungen, Inhalte, Statusbericht, Protokoll, Suchindex, Module, Erscheinungsbild, Textformate.
- **Formulare:** Eine Frage (mit Kategorie und Drupal-Version, über den Editor) wurde gespeichert und angezeigt, eine Antwort dazu auch; die Abstimmungsknöpfe erscheinen.
- **Editor:** CKEditor 5 lädt mit dem Vollbild-Knopf von `ckeditor5_fullscreen` (dort mit angepasster Info-Datei); der Vollbildmodus füllt das ganze Fenster.
- **Klaro:** Der Link „Datenschutz-Einstellungen“ in der Fußzeile öffnet den Dialog; ohne Einwilligung gibt es keinen `iframe` und keine Anfrage an Dritte. Auffällig: Der Dialogtitel lautet unter Klaro 3.2.0-rc2 „Datenschutz“, unter 3.1.2 „Datenschutz-Einstellungen“.
- **Nicht geprüft:** Anmeldung per Kennwort und Rollen jenseits von Konto 1, das tatsächliche Laden eines YouTube-Videos, Handy-Ansicht, Mail und Matrix-Benachrichtigung, OIDC.
- **Einschränkung der Testumgebung:** Der eingebaute PHP-Server liefert die erzeugten Sprach- und Aggregations-Dateien nicht von allein aus; deshalb war dort die CSS- und JS-Bündelung abgeschaltet und ein eigener Router nötig. Das betrifft die Testumgebung, nicht den Code.
