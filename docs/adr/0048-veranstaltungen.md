# ADR-0048: Veranstaltungen als eigener Inhaltstyp

Status: akzeptiert (Dev) · Datum: 2026-12-19

## Kontext
In der Kategorie „Events & Usergroups“ sollen echte Veranstaltungen eingetragen werden können. Geprüft wurde das Rezept `drupal/events` von drupal.org: Es bringt Smart Date, Add Content By Bundle und Pathauto mit. Für unseren Bedarf (Termin mit Beginn und Ende, Ort, Link, Liste kommend und vergangen) reicht der Datumsbereich aus dem Drupal-Kern; zusätzliche Module bedeuten mehr Wartung und mehr Aktualisierungen.

## Entscheidung
Eigenes Modul `dc_events` mit Inhaltstyp **Veranstaltung** (`event`), nur mit Kernmodulen (`datetime_range`, `link`, `options`, `text`).
- **Felder:** Wann (Datumsbereich, Pflicht), Art (Treffen einer Usergroup, Konferenz oder Camp, Sprint oder Contribution-Tag, Workshop oder Schulung, anderes), Format (vor Ort, online, beides), Ort, Link (Webseite oder Anmeldung), Veranstalter (Verweis auf eine Usergroup aus unserem Verzeichnis, optional), Beschreibung.
- **Prüfung im Formular:** Vor Ort und „beides“ brauchen einen Ort, online und „beides“ brauchen einen Link; bei „online“ wird der Ort ausgeblendet.
- **Seite `/veranstaltungen`** (Menü „Veranstaltungen“): Reiter „Kommende“ und „Vergangene“, Karten mit Datumsschild. Eine laufende Veranstaltung zählt bis zu ihrem Ende als kommend. Kommende sind nach Beginn aufsteigend sortiert, vergangene absteigend. Zwischenspeicher höchstens 15 Minuten, damit der Wechsel von kommend zu vergangen von selbst passiert.
- **Block „Nächste Veranstaltungen“** (die drei nächsten) in der rechten Spalte.
- **Rechte:** Angemeldete Mitglieder dürfen eintragen und eigene Einträge ändern oder löschen; Veröffentlichung sofort, Moderation wie bei den übrigen Inhalten (Meldefunktion und Redaktion).
- **Datenschutz:** Der Link ist ein gewöhnlicher Verweis (`rel=nofollow`, neuer Tab); es werden keine Inhalte von der Zieladresse geladen, keine Karten, keine Kalender-Dienste.
- Das Theme bekommt eine Feld-Vorlage mit Klassen (`field--label-inline` usw.), damit Felder mit Beschriftung in einer Zeile stehen; das gilt auch für Ausschreibungen.
- Die Hauptnavigation bricht in mehrere Zeilen um, statt seitlich abgeschnitten zu werden.

## Bewusst nicht gemacht
- Keine Wiederholungstermine, keine Kalenderdatei (ICS), keine Anmeldung auf der Seite (das erfasste Teilnehmerdaten). Kann später folgen, wenn das Team es will.
- Keine Karte (externe Kartendienste wären Tracking).
- Der Veranstalter-Verweis zeigt nur Usergroups, keine Personen.

## Folgen und Tests
- Neues Modul muss auf bestehenden Systemen aktiviert werden (`drush en dc_events`); die Installation legt Rechte und Block an.
- Kernel-Tests (7, 113 Prüfungen): Felder, Aufteilung kommend/vergangen mit Sortierung und Entwürfen, Datumsschild und Zeitraum, Reiter und leerer Zustand, Block, Installation (Rechte, Block nur einmal), Formularprüfung.
- Im Browser angesehen: Liste (dunkel, schmale Breite) und Einzelansicht. Nicht angesehen: Eintragen und Bearbeiten im Formular, Hell-Modus, Handy, Reiter „Vergangene“ im Browser.
