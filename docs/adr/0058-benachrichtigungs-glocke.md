# ADR-0058: Benachrichtigungs-Glocke aus den Danse-Meldungen

Status: akzeptiert (Dev) · Datum: 2026-12-19

## Kontext
Neue Antworten auf gefolgte Fragen erzeugt Danse bereits als Benachrichtigungen (ADR-0012, ADR-0022). Bisher kamen sie nur über den optionalen Matrix-Kanal an. Wer Matrix nicht nutzt, sah nichts. Danse speichert jede Benachrichtigung als eigene Einheit mit dem Merker „gesehen“, unabhängig vom Kanal.

## Entscheidung
- Neues Modul `dc_bell`. Es speichert **nichts zusätzlich**: Es liest die Danse-Benachrichtigungen des angemeldeten Mitglieds und nutzt das vorhandene Feld `seen`.
- Kopfzeile: Glocke mit Zähler der ungelesenen Meldungen (für Gäste nicht vorhanden). Sie klappt ohne Skript auf (`details`) und zeigt die sechs neuesten Meldungen, dazu „Alle ansehen“.
- Seite `/benachrichtigungen`: alle Meldungen der letzten 50, ungelesene fett, „Alle als gelesen markieren“ (Formular mit Token), Link zu „Abos verwalten“ (`/user/{uid}/subscriptions`).
- Ein Klick auf eine Meldung (`/benachrichtigungen/{id}/oeffnen`) markiert sie als gelesen und leitet zur Antwort. Nur die eigene Meldung lässt sich öffnen.
- Angezeigt wird nur, was das Mitglied ohnehin sehen darf: „Neue Antwort auf <Fragetitel>“ mit Link. Unveröffentlichte oder gelöschte Antworten und Fragen ohne Leserecht fallen weg. Kein Antworttext, kein Autorname, wie bei Matrix.
- Der Zwischenspeicher der Kopfzeile wird je Mitglied über das Etikett `dc_bell:<uid>` geleert, wenn Danse eine Benachrichtigung anlegt, ändert oder löscht.
- Aufbewahrung: Danse räumt Meldungen nach seiner eigenen Frist ab (30 Tage, `danse.settings: prune`). Die Glocke ändert daran nichts.

## Folgen
- Voraussetzung ist, dass Danse mit `danse_content` und dem Push Framework läuft (`scripts/setup-notifications.sh` aktiviert `dc_bell` mit).
- Weitere Meldungsarten (zum Beispiel Antwort angenommen) brauchen einen eigenen Text; bisher erscheinen nur Antworten.
- Kernel-Tests (3) prüfen Zugriff, Zähler, Fremdschutz, Wegfall unsichtbarer Antworten und die Leerung des Zwischenspeichers; sie laufen auf Drupal 11.5 und 12.0.1. Im Browser habe ich die Kopfzeile nur über das ausgelieferte HTML geprüft, nicht optisch.
