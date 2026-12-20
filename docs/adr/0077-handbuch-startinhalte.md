# ADR-0077: Startinhalte für das Handbuch

Status: akzeptiert (Dev) · Datum: 2026-12-20

## Kontext
Das Handbuch soll nicht leer starten. Die Beiträge sind im Teststack entstanden und fehlten damit auf jedem neuen System.

## Entscheidung
- 25 Beiträge liegen in `dc_handbook/data/` (`guides.yml` und je eine HTML-Datei).
- Sie werden bei der Installation und mit `dc_handbook_update_10003` angelegt. Vorhandene Titel bleiben unberührt.
- Autor ist Benutzer 1. Danach werden sie wie jeder Beitrag auf der Seite gepflegt.
- Die Texte sind eigene Formulierungen. Eine Kursunterlage diente nur als Themenplan.

## Folgen
- Spätere Änderungen an den Dateien wirken nicht auf schon angelegte Beiträge.
- Versionsangaben im Text veralten; die Redaktion prüft sie bei neuen Drupal-Versionen.
