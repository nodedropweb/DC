# ADR-0013: Teststrategie für eigene Module (Unit + Kernel)
**Status:** akzeptiert · **Datum:** 2026-12-17
**Kontext:** Eigener Code (`dc_oidc`, `dc_pf_matrix`) betrifft Anmeldung und Datenschutz und braucht automatische Tests, nicht nur manuelle Ende-zu-Ende-Läufe.
**Entscheidung:**
- PHPUnit 11 (Dev-Abhängigkeiten: `phpunit/phpunit`, `behat/mink` für den Core-Bootstrap, `phpspec/prophecy-phpunit`, `mikey179/vfsstream`, `colinodell/psr-testlogger`). Bewusst **nicht** `drupal/core-dev` (Browser-Test-Pakete, in der Sandbox nicht installierbar).
- Konfiguration `drupal/phpunit.xml.dist`; Ausführung mit `./scripts/test.sh [unit|kernel]` im `php`-Container.
- **Unit:** Logik ohne Drupal-Container (Nachrichtentext, Bot mit gemocktem HTTP-Client, nonce-Store).
- **Kernel:** echte Drupal-Verdrahtung (Service-Dekoration von `simple_oauth`, nonce im **echt signierten** ID-Token, Kanal-Entdeckung, Opt-in, Retry-Logik, Löschung der Nutzerdaten, Text ohne Kommentar/Autor).
- **Kernel-Tests laufen gegen eine eigene SQLite-Datei, nie gegen die Drupal-Datenbank.**
**Vorfall (gelernt):** Der erste Kernel-Lauf gegen die Dev-MariaDB (`SIMPLETEST_DB` mit Präfix) hat die Tabellen der Dev-Installation gelöscht. Im Wegwerf-Stack der Sandbox folgenlos, in einer echten Umgebung Datenverlust. Daher SQLite; `test.sh` und dieser ADR halten das fest.
**Wirksamkeit geprüft:** Absichtlich eingebaute Fehler (nonce nicht ausgeben; Kommentartext in die Nachricht) ließen drei Tests fehlschlagen; danach alles wieder grün.
**Lücke, die ein Test verfehlte:** Ein Kernel-Test übergab dem Kanal eine Danse-Benachrichtigung, das Push Framework übergibt aber die Nutzlast-Entität (den Kommentar). Erst der Ende-zu-Ende-Lauf zeigte den allgemeinen Ersatztext. Behoben, beide Varianten sind jetzt getestet. Lehre: Tests an echten Aufrufen ausrichten, Ende-zu-Ende bleibt Pflicht.
**Stand:** 27 Tests (Unit + Kernel) grün. Nicht abgedeckt: Browser-/Functional-Tests (SSO-Login im Browser läuft nur als manuelles Playwright-Skript außerhalb des Repos), Redis-Zweig.
