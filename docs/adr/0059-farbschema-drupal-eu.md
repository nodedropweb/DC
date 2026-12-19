# ADR-0059: Farbschema „Drupal EU“ nach dem Theme la_eu

Status: akzeptiert (Dev) · Datum: 2026-12-19

## Kontext
Gewünscht war eine Theme-Variante fürs Forum, die dem Drupal-Projekt `la_eu` (Local Association, EU-Sites, drupal.org/project/la_eu) folgt. Dessen Theme „themekit“ ist hell, mit Blau (`#0678be`, `#53b0eb`, `#126699`), Violett (`#8017b3`, `#9a41b9`), Grün (`#098147`, `#15be11`), Rot `#ef3934`, Grau `#1b1c1e` bis `#f8f8f8` und Verläufen im Quellcode, die auf der Seite drupal.de (dort läuft das Theme) aber nicht vorkommen: gemessen sind dort flache Farben, eckige Ecken, Knöpfe in Großbuchstaben mit Abstand, weiße Karten mit Schatten. Die Schrift lädt dort von einem Google-Server (Ubuntu).

## Entscheidung
- Neues Farbschema **„Drupal EU (la_eu)“** (`data-palette="drupaleu"`) in der Darstellungs-Auswahl, neben Dracula, Drupal e.V., Meer, Wald, Glut und Schiefer (ADR-0046, ADR-0050).
- Hell übernimmt die Farbwerte von `la_eu` (Rot etwas dunkler, damit der Kontrast reicht). Dunkel ist eine eigene Ableitung aus denselben Tönen, mit helleren Stufen, damit dunkle Schrift auf Knöpfen lesbar bleibt. Knöpfe und Hervorhebungen sind wie auf drupal.de flach (kein Verlauf).
- Übernommen werden nur Farbwerte. **Keine** Logos, Bilder, Symbolschrift oder Schrift; die Seite lädt weiterhin nichts von fremden Servern. Der Aufbau (Kopfzeile, Seitenleiste, Forum-Bausteine) bleibt der des Forums; „Drupal EU“ übernimmt Farben und Formen von `la_eu`, nicht dessen Seitenstruktur.
- Die Formensprache kommt aus dem Quellcode von `la_eu` (themekit: `$global-radius: 0`, Knöpfe, Listenpunkte, Tabellenköpfe) und der Messung auf drupal.de: eckige Ecken (die Radius-Werte des Themes werden auf 0 gesetzt), flache Knöpfe in Großbuchstaben mit Buchstabenabstand, Schatten statt Rahmen bei Karten, blaue Textmarkierung, grün/violett/blaue Listenpunkte, Tabellenköpfe mit blauer Linie. Das liegt in `css/la-eu.css` und gilt nur bei `data-palette="drupaleu"`.
- Die Schrift Ubuntu wird nur benutzt, wenn sie auf dem Gerät installiert ist, sonst bleibt Noto Sans. Wir laden sie nicht von Google und legen sie nicht ab (Lizenz und Datenschutz müssten erst geklärt werden).
- Das Schema steht in `tokens.css`, `code.css` (Codefarben), `hero.css` (Ringfarben) und im Schalter. Der Standard bleibt Dracula.
- Kontrast gemessen (WCAG): Text auf Hintergrund 16,1 hell und 16,7 dunkel, weicher Text 6,7 und 8,2, Links 6,2 und 9,5, Knopftext 4,7 bis 10,2, Fehlerfarbe 5,6 hell.

## Folgen
- Die Drupal-Association-Marke und ihre Logos bleiben außen vor (ADR-0044/0046/0050); der Name im Schalter nennt das Projekt `la_eu` nur als Farbvorlage.
- Wer mehr als die Farben will (Aufbau, Kopfzeile, Bildsprache), braucht eine eigene Entscheidung und eine Klärung der Rechte.
