# ADR-0068: Anleitung beim Stellen einer Frage

Status: akzeptiert · Datum: 2026-12-19

## Entscheidung
Wer eine neue Frage stellt, sieht über dem Formular eine kurze Anleitung; das Textfeld ist mit Überschriften vorausgefüllt (`dc_forum`). Eine unveränderte Gliederung lässt sich nicht speichern. Inhaltlich orientiert am Kapitel „Probleme melden“ des deutschen Drupal-Benutzerhandbuchs, eigener Text.

## Verworfen
`content_templates` mit `quick_node_clone`, auf dem Testsystem ausprobiert: Bei genau einer Vorlage, die immer geladen wird, bringt das nichts. Es hätte Kopierrechte für Mitglieder samt Absicherung, Core „Media“ und den Verzicht auf Drupal 12 gekostet (`quick_node_clone` 1.22 erlaubt nur `^10 || ^11`).

## Folgen
- Anleitung und Gliederung ändert man im Code, nicht im Browser.
- Angaben zum Stack stehen als Text in der Frage, nicht in eigenen Feldern.
