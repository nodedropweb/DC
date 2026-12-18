# ADR-0018: Visuelles Design des Themes (Discourse-artig, datensparsam)

Status: akzeptiert (Farben abgelöst durch [ADR-0035](0035-modernes-erscheinungsbild.md)) · Datum: 2026-12-17

## Kontext
Die heutige Seite drupalcenter.de ist ein dreispaltiges Portal-Layout mit Cookie-Banner, sehr kleiner Schrift und allen Inhalten (Forum, Handbuch, Jobs, Events) in Seitenspalten. Gelöste Fragen werden von Hand im Titel markiert („[geloest]“, „[erledigt]“). Der Besitzer wünscht ein modernes, Discourse-artiges Theme.

## Entscheidung
- **Layout:** Kopfzeile (Wortmarke, zentrale Suche, Konto), links Kategorien (Farbpunkt + Themenanzahl) und „Mehr“ (Handbuch, FAQ, Jobs, Events), rechts die Themenliste mit Filtern *Neu · Unbeantwortet · Gelöst · Top*. Mobil klappen die Kategorien zu einer horizontalen Chip-Leiste.
- **Prägendes Element:** gelöste Fragen und akzeptierte Antworten tragen einen **grünen Randstreifen und ein ✔** – ersetzt das manuelle „[geloest]“ im Titel. Alles andere bleibt ruhig (Listenzeilen statt Kachel-Karten, keine Schatten).
- **Typografie (wie der Project Store):** *Urbanist* für Überschriften, Wortmarke und Zahlen, *Noto Sans* für Fließtext, *JetBrains Mono* nur für Code und Tags; alle **selbst gehostet** (OFL, `fonts/`), Skala 1,2.
- **Farben (Vorgabe des Besitzers: Palette des „Project Store“-Konzepts):** Marineblau `#0a1330` (Grund) und `#12285f` (Flächen), Drupal-Cyan `#009cde` (Akzent, Dunkelmodus-Buttons), helle Kachel `#ceecf7`, Gelb `#ffc423` für Badges; ausgelesen aus dem Feature-Tour-PDF. Hell: Navy-Buttons, Links in abgedunkeltem Cyan `#0068a0` (Kontrast ≥ 5,5:1, reines Cyan wäre zu hell für Text). Grün nur für „gelöst“. **Dunkel ist Standard** (Project-Store-Look), Hell per Umschalter (`localStorage`, kein Cookie; ADR-0019). Alle Werte in `css/tokens.css`.
- **Komponenten (SDC):** `site-header`, `category-nav`, `topic-tabs`, `topic-row`, `avatar`, dazu `vote-buttons`, `reputation-card`, `faq-item`. Gemeinsame Design-Tokens in `css/tokens.css`.

## Privacy by Design
- Keine externen Schriften, Bilder oder Skripte; **kein Gravatar** – Avatare sind lokal erzeugte Initialen-Kreise (Farbe aus der Benutzer-ID).
- **Keine Aufrufzähler** in der Themenliste (kein Tracking-artiger Datenbestand); gezeigt werden nur Antworten und letzte Aktivität.
- Kein Cookie-Banner nötig, solange keine Tracking-/Komfort-Cookies über die Sitzung hinaus gesetzt werden (vor Produktion mit der Datenschutzdokumentation prüfen).

## Barrierefreiheit
Hohe Kontraste (Hell/Dunkel), sichtbarer Fokus, „Zum Inhalt springen“, `prefers-reduced-motion`, Kein formaler Test (axe/WCAG) bisher.

## Offen
- Liste/Kategorien sind seit ADR-0019 an echte Daten angebunden.
- Datumsformat (derzeit Drupal-Standard, englisch), Profilfelder-Layout, Logo/Wortmarke final, Browser-Test im Stack.
