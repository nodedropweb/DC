# ADR-0071: Farbschema "Legacy" nach dem bisherigen drupalcenter.de

Status: akzeptiert (Dev) · Datum: 2026-12-20

## Kontext
Wer das bisherige Drupalcenter kennt, soll dessen Aussehen wählen können.

## Entscheidung
- Weiteres Farbschema im Menü "Design" (`data-palette="legacy"`, `dc_theme/css/legacy.css`): blauer Kopfverlauf, dunkelblaue Navigationsleiste mit Reitern, hellblaue Kategorien links, cremefarbene Kästen rechts, grüne Termine und Knöpfe, Arial.
- Die Farbwerte stammen von der Live-Seite (Theme "bluecenter"). Von den Grafikdateien wird nur das alte Logo übernommen (`dc_theme/images/legacy/logo.gif`, von drupalcenter.de, selbst gehostet).
- "Legacy" ist wie das Original immer hell; `theme-toggle.js` setzt dafür `data-theme="light"`, die gespeicherte Moduswahl bleibt erhalten.
- Abweichungen wegen des Kontrasts: etwas dunkleres Blau und Grün hinter weißer Schrift, dunkle Schrift auf den hellgrünen Knöpfen.

## Folgen
- Der Aufbau der Seite bleibt der neue (Spalten, Blöcke, Listen); es ist kein Nachbau des alten Seitenaufbaus.
