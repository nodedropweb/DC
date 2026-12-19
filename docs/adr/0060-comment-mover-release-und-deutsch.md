# ADR-0060: Comment Mover im Release-Image, deutsche Beschriftungen und Übersetzungen von localize.drupal.org

Status: akzeptiert (Dev) · Datum: 2026-12-19

## Kontext
Comment Mover (ADR-0043) verschiebt Antworten zwischen Fragen und macht aus einer Antwort eine Frage. Das Modul kommt als Entwicklungsstand `2.0.x-dev` und wird von Composer als **Git-Quelle** geholt (`composer.lock`: Typ git, Archiv gibt es nicht). Das Basis-Image enthält kein `git`; der Bau des unveränderlichen Release-Images (ADR-0038) würde daran scheitern. Außerdem standen die Beschriftungen des Moduls („Cut“, „Paste“, „Clear clipboard“) auf Englisch.

## Entscheidung
- **`git` nur in der Bauphase** von `docker/drupal/Dockerfile.release` (`apk add --no-cache git` vor `composer install`). Das fertige Image enthält kein `git`, die Laufzeit ändert nichts am Code.
- **Deutsche Beschriftungen** in `dc_de/translations/de.po` („Ausschneiden“, „Einfügen“, Zwischenablage, Hinweise bei Fehlern). Ein Update-Hook (`dc_de_update_10002`) liest sie auf bestehenden Installationen neu ein.
- Ein Test in `dc_de` prüft die wichtigsten Texte.
- **Übersetzungen von localize.drupal.org** (auf Wunsch am 2026-12-19): Einmalig heruntergeladen von `ftp.drupal.org/files/translations` und eingecheckt unter `dc_de/translations/ldo/` (Kern 11.5.1 und die eingesetzten Module `danse`, `honeypot`, `klaro`, `matrix_api`, `push_framework`, `simple_oauth`, `votingapi`, `comment_mover`; Quellen und Stand in der dortigen `README.md`, Lizenz GPL-2.0-or-later). Der Import liest zuerst diese Dateien (sie füllen nur Lücken und überschreiben nichts Angepasstes) und danach unsere eigene `de.po`, die immer gewinnt. **Zur Laufzeit wird nichts abgerufen** (ADR-0020 bleibt). Neue Stände holt man bewusst von Hand.

## Folgen
- Die Übersetzungen von localize.drupal.org sprechen überwiegend mit „Sie“ (im Kern etwa 160 Texte, nur 4 mit „Du“). Unsere Texte verwenden „Du“. Wo beides aufeinandertrifft, kann die Oberfläche gemischt wirken, solange wir nicht jede Sie-Fassung in `de.po` durch eine Du-Fassung ersetzt haben. Das bleibt eine Aufgabe der Redaktion.
- Für `advancedqueue`, `consumers`, `redis`, `search_api` und `smtp` gibt es für die eingesetzte Version keine Datei.
- Sobald es ein Release von Comment Mover für Drupal 12 gibt, stellen wir von `2.0.x-dev` auf das Release um; dann entfällt `git` im Bau wieder (Drupal-12-Bericht).
- Nicht gebaut und nicht geprüft: der Bau des Release-Images selbst auf dieser Maschine (siehe Bericht zur Änderung); der Rest des Moduls bleibt unverändert.
