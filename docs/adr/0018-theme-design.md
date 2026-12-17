# ADR-0018: Visuelles Design des Themes (Discourse-artig, datensparsam)

Status: akzeptiert · Datum: 2026-12-17

## Kontext
Die heutige Seite drupalcenter.de ist ein dreispaltiges Portal-Layout mit Cookie-Banner, sehr kleiner Schrift und allen Inhalten (Forum, Handbuch, Jobs, Events) in Seitenspalten. Gelöste Fragen werden von Hand im Titel markiert („[geloest]“, „[erledigt]“). Der Besitzer wünscht ein modernes, Discourse-artiges Theme.

## Entscheidung
- **Layout:** Kopfzeile (Wortmarke, zentrale Suche, Konto), links Kategorien (Farbpunkt + Themenanzahl) und „Mehr“ (Handbuch, FAQ, Jobs, Events), rechts die Themenliste mit Filtern *Neu · Unbeantwortet · Gelöst · Top*. Mobil klappen die Kategorien zu einer horizontalen Chip-Leiste.
- **Prägendes Element:** gelöste Fragen und akzeptierte Antworten tragen einen **grünen Randstreifen und ein ✔** – ersetzt das manuelle „[geloest]“ im Titel. Alles andere bleibt ruhig (Listenzeilen statt Kachel-Karten, keine Schatten).
- **Typografie:** *Atkinson Hyperlegible Next* (Fließtext/Überschriften) und *JetBrains Mono* (nur Code, Tags, Versionen); beide **selbst gehostet** (OFL, `fonts/`), Skala 1,2.
- **Farben (Drupal-Palette, Vorgabe des Besitzers):** Die Palette folgt der Claro-Oberfläche, die auch das Project-Browser-Modul nutzt: Primärblau `#003ecc`, Text `#232429`, Hintergrund `#f3f4f9`, Linien `#d3d4d9`. Das klassische Drupal-Blau `#0678be` steht als Akzent in der Wortmarke. Grün nur für „gelöst“, Gold nur für Badges; sechs Kategoriefarben gleicher Sättigung. **Dunkelmodus** über `prefers-color-scheme`. Alle Werte stehen in `css/tokens.css`.
- **Komponenten (SDC):** `site-header`, `category-nav`, `topic-tabs`, `topic-row`, `avatar`, dazu `vote-buttons`, `reputation-card`, `faq-item`. Gemeinsame Design-Tokens in `css/tokens.css`.

## Privacy by Design
- Keine externen Schriften, Bilder oder Skripte; **kein Gravatar** – Avatare sind lokal erzeugte Initialen-Kreise (Farbe aus der Benutzer-ID).
- **Keine Aufrufzähler** in der Themenliste (kein Tracking-artiger Datenbestand); gezeigt werden nur Antworten und letzte Aktivität.
- Kein Cookie-Banner nötig, solange keine Tracking-/Komfort-Cookies über die Sitzung hinaus gesetzt werden (vor Produktion mit der Datenschutzdokumentation prüfen).

## Barrierefreiheit
Hohe Kontraste (Hell/Dunkel), sichtbarer Fokus, „Zum Inhalt springen“, `prefers-reduced-motion`, Atkinson Hyperlegible Next wegen Lesbarkeit. Kein formaler Test (axe/WCAG) bisher.

## Offen
- Die Themenliste/Kategorien sind noch **nicht an echte Daten angebunden** (nächster Schritt: Taxonomie „Kategorien“, Fragenliste per View, Frageformular); die Screenshots zeigen echtes Komponenten-Markup mit Beispieldaten.
- Datumsformat (derzeit Drupal-Standard, englisch), Profilfelder-Layout, Logo/Wortmarke final, Browser-Test im Stack.
