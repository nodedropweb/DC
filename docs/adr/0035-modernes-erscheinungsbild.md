# ADR-0035: Modernes Erscheinungsbild im Dracula-Stil (löst die Farben aus ADR-0018 ab)

Status: akzeptiert (Dev) · Datum: 2026-12-18

## Kontext
Das Theme folgte bisher der Palette des „Project Store“-Konzepts (Marineblau, Drupal-Cyan; ADR-0018) und wirkte flach: Listenzeilen ohne Tiefe, Bildlaufleisten an den Reitern, keine erkennbare Handschrift. Der Besitzer wünscht ein moderneres Aussehen und nannte als Vorbild die Seite von Dracula Pro (dunkler Grund, Farbverlauf als Akzent, großzügige Flächen).

## Entscheidung
- **Farben:** Dunkel bleibt der Standard. Grundlage ist das **freie Dracula-Farbschema (MIT-Lizenz)**: Violett `#bd93f9`, Pink `#ff79c6`, Cyan `#8be9fd`, Grün `#50fa7b`, Orange `#ffb86c`, Gelb `#f1fa8c`; Flächen `#191a21`, `#21222c`, `#282a36`. Das **bezahlte Dracula-Pro-Schema, seine Grafiken und seine Texte werden nicht übernommen**; übernommen ist nur die Gestaltungsidee.
- **Hell** ist ein eigenes Gegenstück (Violett `#6b3fd4`, Fläche `#f6f5fb`), kein Teil von Dracula; weiter nur auf Wunsch über den Umschalter.
- **Akzent:** Ein Farbverlauf Pink → Violett (hell: Magenta → Violett) für Buttons, die „.de“-Marke der Wortmarke und den Strich unter Seitenüberschriften; auf der Seite ein weiches Lichtfeld oben.
- **Karten statt Zeilen:** Themenzeilen, Antworten, FAQ-Einträge, Usergroup- und Reputationskarten haben abgerundete Rahmen (14 px); beim Überfahren hebt sich die Themenzeile leicht und der Rahmen nimmt das Violett an. Gelöste Fragen und angenommene Antworten tragen einen grünen Verlauf und das Häkchen (das prägende Element aus ADR-0018 bleibt).
- **Kopfzeile** halbtransparent mit Weichzeichner (bleibt beim Scrollen oben); **Reiter** (Neu, Unbeantwortet … und Drupal-Version) als abgerundete Schaltflächen ohne Bildlaufleisten, die Versionsleiste kleiner in Monospace.
- **Typografie, Schriften, Layout** bleiben (Urbanist, Noto Sans, JetBrains Mono, selbst gehostet; Skala 1,2).
- **Technik:** Neue Tokens (`--dc-surface-2`, `--dc-grad`, `--dc-code`, `--dc-glow`, `--dc-shadow`, `--dc-radius`) in `css/tokens.css`; globale Politur in `css/modern.css` (nach `base.css`), Komponenten in ihren eigenen CSS-Dateien. Es gibt weiter **keine externen Ressourcen**, kein JavaScript dazu.

## Barrierefreiheit
Alle Text-Farbpaare erreichen WCAG AA (mindestens 4,5:1), in Dunkel und Hell; Kategoriepunkte und Hervorhebungen mindestens 3:1. Geprüft mit einem kleinen Skript über die Tokens (kleinste Werte: Dunkel 5,3, Hell 4,6 bei Punkten und 4,8 bei „gelöst“ auf getöntem Grund). Fokus bleibt sichtbar (Cyan bzw. Violett), `prefers-reduced-motion` schaltet Übergänge ab, im Kontrastmodus des Systems (`forced-colors`) fällt der Verlaufsstrich auf die Systemfarbe zurück.

## Nebenbei behoben
- **Handy:** Die Chip-Leiste der Kategorien weitete die Spalte, sodass Titel rechts über den Rand liefen (Raster `minmax(0, 1fr)`).
- **Avatare** folgten dem Betriebssystem statt dem gewählten Modus; sie nutzen jetzt einen Farbton als Eigenschaft und folgen dem Umschalter.

## Prüfung
Im Dev-Stack mit Demodaten (acht Fragen, Antworten, gelöste und ungelöste; danach gelöscht): Themenliste, Fragenseite, Usergroups und Anmeldung in Dunkel, Themenliste in Hell, Handyansicht (375 px). Die Forum-Tests laufen unverändert durch (29 Tests). **Nicht geprüft:** Safari und Firefox, Druckansicht, ein automatischer Barrierefreiheits-Test (axe) und die Admin-Oberfläche (sie nutzt das Admin-Theme).

## Offen
- Startseite mit größerem Kopfbereich (Titel, Suche, „Frage stellen“) im Stil der Dracula-Seite, falls gewünscht.
- Logo und Wortmarke final; Favicon in den neuen Farben.
- Browser-Tests und axe-Prüfung vor dem Livegang.
- Englische Kernhinweise wie „Log in or register to post comments“ unter Antworten (Übersetzung steht in der Lückenliste bei den deutschen Texten).
