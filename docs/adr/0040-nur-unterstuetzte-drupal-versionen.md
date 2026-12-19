# ADR-0040: Im Forum nur Drupal 11, 12 und neuer

Status: akzeptiert (Dev) · Datum: 2026-12-19

## Kontext
ADR-0033 führte das Feld „Drupal-Version“ mit den Werten 11 bis 7 und „älter“ ein. Drupal 10 ist seit dem 11. Dezember 2026 am Ende des Supports, alles davor schon länger. Neue Fragen und Filter zu Versionen ohne Sicherheitsupdates sind keine sinnvolle Auswahl.

## Entscheidung
- **Auswahl und Filter** bieten nur noch Drupal 12 und 11 an (neueste zuerst). Neue Hauptversionen kommen als weiterer Eintrag der Feldkonfiguration dazu; `Versions::MIN_SUPPORTED` (derzeit 11) legt fest, ab wann etwas als unterstützt gilt. Wird Drupal 11 eingestellt (Anfang Dezember 2028), wird der Wert auf 12 gesetzt.
- **Bestehende Fragen bleiben** wie sie sind. Ihr Wert heißt jetzt „Drupal 10 (Support beendet)“ usw. und wird so angezeigt. Wer eine alte Frage bearbeitet, sieht ihren Wert weiter in der Auswahl; sonst sind ältere Werte nicht wählbar (`hook_options_list_alter`, Klasse `VersionHooks`).
- **Alte Fragen bleiben auffindbar:** `/fragen?v=10` funktioniert weiter und zeigt den Filter als aktiven Reiter, ohne dass Drupal 10 in der Leiste steht.
- **Bestehende Seiten:** `dc_forum_update_10004` ergänzt Drupal 12, markiert die älteren Werte und ändert keine Fragen (wiederholbar).

## Folgen
- Die Reiterleiste ist kürzer und enthält nur, was für Neues zählt.
- Test: 41 Forumtests, 962 Assertions grün (neu: nur unterstützte Versionen in Leiste und Formular, älterer Wert bleibt bei bestehender Frage, Update wiederholbar).
