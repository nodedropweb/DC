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
