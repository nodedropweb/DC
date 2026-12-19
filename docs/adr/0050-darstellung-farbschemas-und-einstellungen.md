# ADR-0050: Weitere Farbschemas, Darstellungsoptionen und Druckansicht

Status: akzeptiert (Dev) · Datum: 2026-12-19

## Kontext
Das Theme bot nur Dunkel/Hell und zwei Farbschemas. Kostenpflichtige „Pro“-Themes bieten typischerweise mehrere Farbvarianten, Anpassung an Gerät und Sehvermögen sowie eine saubere Druckansicht. Deren Paletten und Dateien werden nicht übernommen (Lizenz); die Farben hier sind eigene Abstimmungen.

## Entscheidung
Das Menü „Design“ in der Kopfzeile bietet jetzt:
- **Modus:** Dunkel (Standard), Hell, **Automatisch** (folgt dem Gerät und wechselt mit ihm).
- **Farbschema:** Dracula (Standard), Drupal e.V., sowie neu **Meer**, **Wald**, **Glut** und **Schiefer**, je dunkel und hell. Neue Schemas sind ein weiterer Block mit Variablen in `css/tokens.css`.
- **Kontrast:** Normal oder Hoch (volle Textfarbe, kräftige Linien, unterstrichene Links, dicker Fokusrahmen).
- **Schriftgröße:** Normal, Groß (112,5 %), Sehr groß (125 %).
- **Dichte:** Normal oder Kompakt (engere Zeilen und Karten).
- **Bewegung:** Normal oder Reduziert (zusätzlich zur Systemeinstellung).
- „Zurücksetzen“ stellt alles auf den Standard.
Alles bleibt nur im Browser (`localStorage`); kein Cookie, nichts geht an den Server.

Außerdem:
- **Codefarben** folgen dem Farbschema (alle außer Dracula leiten sie aus den Schemafarben ab).
- **Druckansicht** (`css/print.css`): nur Inhalt, schwarz auf weiß, ohne Kopf, Navigation, Seitenspalten und Knöpfe, Linkadressen im Text sichtbar, Codeblöcke und Antworten nicht über Seitenumbrüche zerrissen.
- **Kategoriekarten** zeigen jetzt den Ring mit Drupal-Tropfen aus der Vorlage des Drupal e.V. in Tönen der Kategoriefarbe (je Karte anders gedreht), eingebettet statt als sechs SVG-Dateien. Die Marken-Hinweise aus ADR-0044 gelten unverändert.

## Bewusst nicht gemacht
- Keine Speicherung der Einstellungen im Konto (wäre ein Datenbestand über Personen).
- Keine Übernahme der Dracula-Pro-Varianten.

## Folgen und Tests
- Im Browser angesehen: Wechsel von Schema, Größe, Dichte, Kontrast und Modus (Attribute und Speicherung), Meer dunkel, Glut hell, Zurücksetzen, Kategorieübersicht. Nicht angesehen: Wald, Schiefer, Automatisch mit gewechseltem Gerätemodus, Handy, Druckvorschau, Tastaturbedienung des Menüs. Kein automatischer Test für das Skript und die Druckansicht.
- Die Kompaktansicht erfasst nur die wichtigsten Karten und Listen, nicht jedes Element.
