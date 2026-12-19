# ADR-0057: Bestenliste aus der berechneten Reputation, ohne Userpoints und Gamification

Status: akzeptiert (Dev) · Datum: 2026-12-19

## Kontext
Die alte Seite drupalcenter.de hatte eine Rangliste, gebaut mit Userpoints. Geprüft wurden die Drupal-Module `userpoints` und `gamification`:
- `userpoints` 2.x erlaubt laut Info-Datei nur Drupal 9; das Ticket für Drupal 11 ist seit April 2025 offen („needs work“). Jede Punkteänderung ist dort eine Revision eines laufenden Gesamtstands, einzelne Buchungen lassen sich nicht sauber korrigieren oder löschen (Ticket #3314902).
- `gamification` hängt an `userpoints (<2.0.0-beta2)`, bringt Bausteine wie Fivestar, Forward und Quiz mit, die wir nicht brauchen, und hat keine Dokumentation.
- Wir berechnen Reputation und Abzeichen bereits selbst aus Stimmen und akzeptierten Antworten (ADR-0014, ADR-0051) und speichern keinen Punktestand.

## Entscheidung
- Weder `userpoints` noch `gamification` werden eingesetzt.
- Neue Seite `/bestenliste` (Hauptmenü, neben „Abzeichen“) mit Reitern **Gesamt**, **Letzte 30 Tage**, **Letzte 7 Tage**. Sie zeigt Rang, Name, hilfreiche Stimmen, akzeptierte Antworten und Reputation, höchstens 50 Mitglieder. Gleiche Punkte teilen sich den Rang.
- Grundlage ist der Dienst `dc_community.leaderboard`: dieselben Regeln wie `Reputation` (Stimmen auf eigene Beiträge und Selbst-Akzeptierung zählen nie), Berechnung zur Abfragezeit, **nichts wird zusätzlich gespeichert**. Die Seite wird fünf Minuten zwischengespeichert.
- Zeiträume: Stimmen zählen nach ihrem Zeitstempel. Wann eine Antwort akzeptiert wurde, wird nicht gespeichert; im Zeitraum zählt deshalb die akzeptierte Antwort, die in diesem Zeitraum geschrieben wurde. Die Seite sagt das offen.
- **Ausblenden:** Im eigenen Profil gibt es den Haken „In der Bestenliste nicht anzeigen“ (Standard: sichtbar, weil nur Name und Reputation erscheinen, die ohnehin öffentlich sind). Der Wert liegt in `user.data`, verschwindet mit dem Konto und steht im Datenauszug (`bestenliste_ausgeblendet`). Gesperrte Konten und Konten ohne Punkte erscheinen nicht.
- Namen sind nur dann Links zum Profil, wenn der Besucher das Recht „Benutzerprofile ansehen“ hat.

## Folgen
- Wird die Reputationsregel geändert (`ReputationCalculator`), gilt sie automatisch auch für die Liste.
- Bei sehr vielen Stimmen kann die Abfrage teurer werden; dann wäre eine Zwischentabelle nötig (würde Daten zusätzlich speichern, deshalb erst bei Bedarf und mit eigenem ADR).
- Kernel-Tests prüfen Rangregeln, Ausblenden, gesperrte Konten, Gleichstand und Zeiträume; sie laufen auf Drupal 11.5 und 12.0.1.
