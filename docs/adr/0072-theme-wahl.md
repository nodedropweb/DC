# ADR-0072: Theme im Menü "Design" wählbar

Status: akzeptiert (Dev) · Datum: 2026-12-20

## Kontext
Neben `dc_theme` gibt es `dc_eu` (ADR-0059). Besucher sollen selbst wechseln können. Außerdem stand der Knopf "Design" mitten im Kopf, im Schema "Legacy" störend neben dem Logo.

## Entscheidung
- Der Knopf steht am Ende der Kontozeile. Das Menü liegt in `dc_theme/templates/includes/look-menu.html.twig` und wird von beiden Themes genutzt; in `dc_eu` enthält es Theme und Farbschema; die Wahl eines Farbschemas wechselt dort zu Drupal Center.
- Neues Modul `dc_look`: Theme-Negotiator (Priorität -50, die Verwaltungsoberfläche bleibt unberührt) und eine Regel, die den Seiten-Cache für Gäste bei gesetztem Cookie umgeht.
- Die Wahl steht im Cookie `dc_layout` (nur der Theme-Name, ein Jahr, `SameSite=Lax`). Es entsteht erst durch die eigene Wahl und wird beim Standard-Theme gelöscht. Damit weicht diese eine Einstellung von ADR-0046 (nur `localStorage`) ab, weil der Server das Theme kennen muss.

## Folgen
- Die Datenschutzerklärung muss das Cookie `dc_layout` nennen (als funktional, ohne Einwilligung). Ergänzt am 2026-12-20; rechtlich noch zu prüfen.
- `dc_eu` braucht seine Block-Platzierungen (`scripts/setup-theme-eu.sh`); neue Blöcke dort nachziehen.
- Gäste mit abweichendem Theme bekommen keine Seiten aus dem Seiten-Cache.
