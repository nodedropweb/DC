# dc_eu: Drupal Center im Aussehen von drupal.de

Dieses Theme übernimmt das fertig gebaute CSS und JS des Themes **themekit** aus dem Projekt
[la_eu](https://www.drupal.org/project/la_eu) (Local Association, EU-Sites), mit dem auch drupal.de läuft.
Quelle: https://git.drupalcode.org/project/la_eu (Zweig 2.x, Stand 2026-12-04), Lizenz GPL-2.0-or-later.

- `dist/`: unverändert aus themekit, nur ohne den Google-Fonts-Import und ohne das Logo der Local Association.
- `fonts/`: Ubuntu (Ubuntu Font Licence 1.0, `fonts/UFL.txt`), Quelle github.com/google/fonts, selbst gehostet.
- `css/`, `templates/`: eigene Anpassung für das Forum (Abbildung auf die Design-Tokens, Kopf und Fuß).
- Basis ist `dc_theme` (Forum-Bausteine); es gibt kein Classy.
- Blöcke gehören zu einem Theme: `scripts/setup-theme-eu.sh` kopiert die Blockplatzierung von dc_theme.

Siehe ADR-0059.

## Foto im Startkasten

`images/hero-hexagon.jpg`: Foto von Andrea Piacquadio (Pexels-Lizenz), zugeschnitten aus den Beispielinhalten von la_eu (`pexels-andrea-piacquadio-3772621.jpg`), selbst gehostet. Zum Tauschen die Datei ersetzen (920 × 816).

## Fotos auf den Übersichtsseiten

Alle unter der Pexels-Lizenz (https://www.pexels.com/license/), am 2026-12-20 geladen, auf 920 × 816 zugeschnitten und selbst gehostet. Der Autor steht direkt am Bild (`dc_eu.theme`).

| Datei | Foto von | Quelle |
| --- | --- | --- |
| `images/hex-faq.jpg` | Pavel Danilyuk | https://www.pexels.com/photo/8761544/ |
| `images/hex-usergroups.jpg` | Matheus Bertelli | https://www.pexels.com/photo/32436096/ |
| `images/hex-events.jpg` | Luis Quintero | https://www.pexels.com/photo/15325468/ |
| `images/hex-handbook.jpg` | Polina Tankilevitch | https://www.pexels.com/photo/6929270/ |
| `images/hex-translate.jpg` | Arturo A | https://www.pexels.com/photo/13752245/ |
| `images/hex-tenders.jpg` | Yan Krukau | https://www.pexels.com/photo/7792841/ |
