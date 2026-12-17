# Auswertung: mglaman/drupalorg-cli

**Stand:** 2026-12-17 · Quelle: README, `composer.json` und `src/Api/Client.php` des Repositories (nur gelesen). Das PHAR wurde bewusst **nicht** heruntergeladen oder ausgeführt.

## Was das Tool ist
Ein PHP-8.2-Kommandozeilenwerkzeug für Drupal.org (REST-API `https://www.drupal.org/api-d7/`) und GitLab (`git.drupalcode.org`). Es ist ein Entwickler-Werkzeug für Beiträge zu Drupal, **kein** Bestandteil von Drupal Center und gehört nicht in die Laufzeit-Container.

## Befehlsgruppen
| Gruppe | Zweck |
|---|---|
| `issue:*` | Issue lesen (`show`, `search`), Fork/Branch/Checkout (`branch`, `setup-remote`, `checkout`, `get-fork`), Credits und Commit-Text (`credits`, `commit-message`) |
| `mr:*` | Merge Requests: `list`, `show`, `diff`, `files`, `status`, `logs` (Pipeline-Fehler) |
| `project:*` | `releases`, `release-notes`, `issues`, `clone`, `contains` (Commit in Branch/Tag?) |
| `maintainer:*` | Issues eines Nutzers, Release-Notes-Generator |
| `mcp:*` | Startet einen MCP-Server über stdio, damit KI-Agenten Drupal.org abfragen können |
| `skill:*` | Liefert Agenten-Anleitungen (Workflow für Issue-Beiträge, Issue-Suche, Zusammenfassungen) |

Besonderheit: Projekte, deren Issue-Queue zu GitLab-Work-Items migriert ist (`field_project_has_issue_queue`), werden automatisch erkannt. Ausgabeformate gibt es auch als `--format=llm`.

## Was wir für Drupal Center daraus nutzen können
1. **Modulbewertung vor der Aufnahme** (sofort nutzbar, umgesetzt): Die API liefert Sicherheits-Coverage, Nutzungszahlen je Branch, Issue-Queue-Typ und Änderungsdatum. → `scripts/check-module.sh <machine_name>`. Beispiel `simple_oauth`: covered, rund 25.700 Sites auf 6.1.x. Regel: Module ohne `covered` nur mit Begründung in einer ADR einsetzen.
2. **Update-Routine:** `project:releases` und `project:release-notes` zeigen, was neue Releases unserer Module ändern. Passt zu Schritt 5 (Betrieb); die Abfrage lässt sich später per Skript oder CI nachbauen (gleiche API-Endpunkte, `field_release_project`, `field_release_build_type`).
3. **Beitrag zurück nach Upstream:** Unser Modul `dc_oidc` (ADR-0011) füllt eine Lücke in `simple_oauth` (OIDC-`nonce`). Der Workflow `issue:search` → `issue:setup-remote` → `issue:checkout` → MR eignet sich, das Upstream einzureichen; damit entfiele unser Eigenmodul. `simple_oauth` nutzt GitLab-Work-Items (`git.drupalcode.org/project/simple_oauth/-/work_items`); eine Suche nach vorhandenen `nonce`-Issues steht noch aus.
4. **Fehleranalyse bei Contrib-Problemen:** `mr:logs`/`mr:status` zeigen Pipeline-Fehler eines Fixes, hilfreich bevor wir einen Patch übernehmen.
5. **Inspiration für die Community-Plattform:** Das Tool zeigt, welche Drupal.org-Daten öffentlich abrufbar sind (Projekte, Releases, Issues, Nutzungszahlen). Für Drupal Center denkbar: Modul-Steckbriefe mit Live-Daten. Dafür gelten Rate-Limits und die Nutzungsbedingungen von Drupal.org; Datenschutz: nur öffentliche Projektdaten, keine Nutzerdaten.
6. **KI-Unterstützung:** `mcp:serve` und die Skills sind für Entwicklerarbeitsplätze gedacht (Claude Code, Cursor), nicht für den Server. Die Drupal.org-Richtlinie zu KI-Beiträgen (Offenlegung `AI-Generated: Yes (...)`) sollten wir bei Upstream-Beiträgen einhalten.

## Nicht übernehmen
- Das PHAR nicht in Container oder CI ohne Prüfung einbinden (Lieferkettenrisiko); falls gewünscht, gepinnte Version und Prüfsumme.
- Kein Scraping von Drupal.org in der Laufzeit des Stacks.

## Nächste Schritte
- [ ] Vorhandene `nonce`-Issues in der `simple_oauth`-Queue prüfen (manuell oder mit dem CLI auf einem Entwicklerrechner).
- [ ] Entscheiden, ob wir den `nonce`-Beitrag upstream einreichen.
- [ ] `check-module.sh` vor jeder neuen Contrib-Abhängigkeit laufen lassen und das Ergebnis in der zugehörigen ADR vermerken.
