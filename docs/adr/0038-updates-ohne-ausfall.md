# ADR-0038: Updates ohne Ausfall (Blau-Grün-Deployment mit Release-Images)

Status: akzeptiert (Dev getestet) · Datum: 2026-12-19

## Kontext
Bisher läuft der Dev-Stack mit dem Code als Bind-Mount: Änderungen greifen sofort im laufenden Container, Cache-Neuaufbau und Datenbank-Updates passieren an der Live-Seite, und bei Problemen wird Docker oder der Stack neu gestartet. Die lokale Seite ist dabei regelmäßig kurz oder länger weg. Im Livebetrieb ist das nicht tragbar: Ein Update muss im Hintergrund vorbereitet werden, während die alte Version weiter ausliefert.

## Entscheidung
**Unveränderliche Release-Images.** Jedes Release ist ein PHP-Image (`dc-php-release:<tag>`, Code und Abhängigkeiten per `composer install --no-dev` eingebacken) und ein passendes nginx-Image (`dc-web-release:<tag>`, mit den statischen Dateien aus demselben PHP-Image, damit Code und Assets nie auseinanderlaufen). Der Tag ist der Git-Commit. Gebaut wird aus dem Repository, ohne die Live-Seite zu berühren (`scripts/deploy.sh --build-only`). Keine Geheimnisse im Image (`.dockerignore`, Secrets kommen als Docker-Secrets).

**Zwei Slots, blau und grün** (`compose/slot.yaml`, je ein Compose-Projekt `dc-blue` und `dc-green`: PHP, nginx, Cron). Beide teilen Datenbank, Redis, Dateien und Netzwerke des Haupt-Stacks. Je Slot eigen sind das interne Netz zwischen nginx und PHP, der Cache-Namensraum und der PHP-Speicher.

**Umschalten über den Reverse-Proxy.** Caddy liest sein Ziel aus einer austauschbaren Datei (`import /etc/caddy/upstream/active.caddy`, Verzeichnis-Mount). `scripts/deploy.sh` schreibt das neue Ziel und lädt Caddy sanft neu (`caddy reload`): laufende Anfragen werden zu Ende geführt, es wird keine Verbindung abgebrochen.

**Ablauf von `scripts/deploy.sh`:**
1. Release-Images bauen (die Live-Seite läuft unverändert weiter).
2. Datenbank sichern (`deploy/backups/…sql.gz`, nicht im Repository).
3. Neuen Slot starten, auf Gesundheit warten.
4. Im neuen Slot: `drush updatedb`, `config:import` (nur wenn ein Konfigurationsexport mit `.yml`-Dateien existiert; ein leerer Ordner wird bewusst nicht importiert), `cache:rebuild`.
5. Prüfung des neuen Slots über seinen eigenen nginx: Start-, Fragen-, FAQ-, Usergroup- und Anmeldeseite müssen antworten.
6. Proxy umschalten, Zustand merken (`deploy/active`, `deploy/previous`).
7. Alten Slot nach 20 s auslaufen lassen und beenden; sein Release bleibt für `--rollback`.
Bei jedem Fehler vor Schritt 6 bricht das Skript ab, beendet den neuen Slot und lässt die alte Version unberührt live.

**Zwei Versionen auf einer Datenbank (die eigentliche Regel).** Zwischen Schritt 4 und 7 laufen alte Version und neue Datenbank zusammen. Deshalb gilt für jedes Update: **erst erweitern, später aufräumen** (Expand/Contract). Neue Felder, Tabellen und Konfiguration kommen in Release N; entfernt oder umbenannt wird erst in Release N+1, wenn N+1 live ist und N nicht mehr zurückgerollt werden soll. Update-Hooks müssen die vorherige Version weiterlaufen lassen. Ist das ausnahmsweise nicht möglich, startet man `scripts/deploy.sh --maintenance`: nur die Zeit von `updatedb` läuft im Wartungsmodus (Sekunden statt Minuten), alles andere bleibt vorbereitet.

**Gegenseitiges Stören verhindern.** Das Release setzt `DC_RELEASE`; `settings.php` nimmt es als Cache-Präfix, sodass jedes Release seinen eigenen Namensraum im Redis-Cache hat (kompilierter Container, Plugin-Erkennung). Der PHP-Speicher für kompilierte Vorlagen liegt im Container (`/tmp`, tmpfs), nicht auf dem gemeinsamen Dateien-Volume. Alte Cache-Schlüssel verdrängt die Redis-LRU-Regel.

**Zurückrollen.** `scripts/deploy.sh --rollback` startet das vorherige Release, prüft es, schaltet zurück und beendet den neueren Slot. Die Datenbank wird dabei **nicht** zurückgesetzt; daher die Expand/Contract-Regel, und die Sicherung vor jedem Update liegt bereit.

**Entwicklung.** Der Dev-Stack bleibt wie er ist (Bind-Mount, `dc-web-1`); `compose.yaml` wird nicht umgebaut. Das Deploy-Skript lässt sich in Dev ausprobieren. Der erste Lauf erzeugt den Proxy einmalig neu, danach zeigt er auf den aktiven Slot.

## Prüfung (Dev-Stack, WSL)
- Zwei Durchläufe mit absichtlich falscher Konfigurationsprüfung brachen sauber ab (Exit-Code 1, neuer Slot entfernt); die Seite lieferte dabei in einer Dauerabfrage alle 607 Antworten mit 200. Das hat den Fehler im Skript gefunden: ein Ordner ohne Exportdateien wurde als „Konfiguration vorhanden“ gewertet, Drupal hat den Import als „würde alles löschen“ abgelehnt.
- Erfolgreiche Reihe: Deploy 1 (blau), Deploy 2 (grün) mit Dauerabfrage alle 0,2 s über den ganzen Lauf (Bauen, Sichern, Starten, Update, Prüfen, Umschalten, alten Slot beenden): 611 von 611 Antworten mit 200, keine Unterbrechung.
- Rollback unter Dauerabfrage: 239 von 239 Antworten mit 200, aktiver Slot wechselte von grün zurück auf blau.
- Danach Dev-Zustand wiederhergestellt: Proxy zeigt wieder auf `web`, alle Slot-Container und -Netze entfernt.
- Die Dauerabfrage ruft nur `/fragen` auf (anonym, aus dem Cache); sie zeigt, dass keine Verbindung abbricht, aber nicht das Verhalten bei einem echten brechenden Schema-Update.

## Offen
- Keine automatische Prüfung, dass ein Update-Hook die alte Version nicht bricht (heute Review-Regel und ein Test mit der alten Version, wenn nötig `--maintenance`).
- Release-Images liegen nur auf dem Host; für mehrere Hosts oder CI braucht es eine Registry und gemeinsamen Dateispeicher (`drupal_files`).
- `compose/slot.yaml` kennt das Dev-Mailnetz (Mailpit) nicht; im Betrieb geht Mail über den SMTP-Dienst (ADR-0028), in Dev bleibt der normale Stack für Mailtests.
- Der Cron-Container des alten Slots läuft bis zum Beenden mit (Drupal sperrt Cron-Läufe, daher unkritisch).
- Synapse, MariaDB und Redis werden weiterhin einzeln aktualisiert (kurzer Neustart, Mailversand und Matrix-Chat betroffen, Seite bleibt über Redis-Fallback aber erreichbar); ein Ablauf dafür folgt.
- Backups werden nur lokal unter `deploy/backups/` abgelegt; Aufbewahrung, Verschlüsselung und Ablage außerhalb des Hosts sind noch festzulegen (Datenschutz, ADR-0024).
- Die wiederkehrenden Ausfälle des Dev-Stacks durch das Docker-Netz in dieser WSL-Umgebung sind damit nicht behoben (Ursache unbekannt); sie betreffen die lokale Entwicklung, nicht das Verfahren.
