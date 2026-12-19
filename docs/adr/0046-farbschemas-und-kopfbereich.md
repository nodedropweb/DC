# ADR-0046: Farbschema und Modus wählbar, Kopfbereich ohne Überlappung

Status: akzeptiert (Dev) · Datum: 2026-12-19

## Kontext
Der Kopfbereich lag mit seiner Grafik über dem Text (schlecht lesbar). Gewünscht waren eine Variante in den Farben des Drupal e.V. und eine in den Farben unseres Designs, außerdem ein Umschalter für Farbschema und Modus (der alte Knopf kannte nur Hell und Dunkel).

## Entscheidung
**1. Kopfbereich in zwei Spalten:** Text links, Logo rechts in einer eigenen Spalte; das Logo überdeckt nie Text. Unter 52 rem Breite entfällt die Grafik. Das Logo ist eingebettet (SVG im Template) und seine Farben kommen aus CSS-Variablen (`--hero-ring-a/b/c`, `--hero-drop`, `--hero-face`). Es folgt der Vorlage des Drupal e.V. (Ring in drei Farben, Drupal-Tropfen mit Gesicht, ohne Hintergrund).

**2. Zwei Farbschemas** über `data-palette` am `html`-Element, je in Dunkel und Hell:
- **Dracula (Standard):** unser Design auf Basis des freien Dracula-Schemas (MIT); Kopfbereich in Violett und Rosa, Ring in Rosa, Violett und Cyan.
- **Drupal e.V.:** Navy `#12285F`, Rot `#F46351`, Gelb `#FFC423`; Kopfbereich navyblau mit gelben Knöpfen, Ring in Weiß, Rot und Gelb.
Weitere Schemas sind nur ein weiterer Block mit Variablen in `css/tokens.css`. Die kostenpflichtigen Farbvarianten von Dracula Pro werden nicht übernommen.

**3. Umschalter „Design“** in der Kopfzeile (`<details>` mit zwei Gruppen: Modus Dunkel oder Hell, Farbschema). Die Wahl steht nur im Browser (`localStorage`, Schlüssel `dc-theme` und `dc-palette`): kein Cookie, keine Übertragung. Das Skript sitzt im Kopf der Seite und setzt die Attribute vor dem Zeichnen. Ohne JavaScript bleibt der Standard.

## Zu klären
- Markenrecht des Drupal-Tropfens und des Rings (siehe ADR-0044).
- Ob Drupal e.V. als wählbares Schema oder als Standard der Live-Seite dienen soll, entscheidet das Team.

## Folgen und Tests
- Im Browser angesehen: Dracula dunkel, Drupal e.V. dunkel und hell (schmale Breite), Umschalter inklusive Speichern. Nicht angesehen: Dracula hell, Handy, andere Browser, Tastaturbedienung des Menüs (Escape und Klick daneben sind eingebaut, aber nicht ausprobiert). Kein automatischer Test für den Umschalter.
- Die vier Kernel-Test-Gruppen (Forum, Ausschreibungen, Seiten, Usergroups) laufen wie zuvor.
