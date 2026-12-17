# ADR-0025: Barrierefreiheit – automatisierte Prüfung und Korrekturen

Status: akzeptiert · Datum: 2026-12-17

## Kontext
Das Theme soll WCAG 2.2 AA erfüllen. Geprüft wurde mit axe-core (Tags wcag2a/2aa, wcag21a/aa, wcag22aa, best-practice) im laufenden Docker-Stack über neun Seiten (Fragenliste, Kategorie, Frage anonym/angemeldet, FAQ, Anmeldung, Frage stellen, Profil, Profil bearbeiten) in Dunkel, Hell und mobil (390 px).

## Befunde und Korrekturen
- Überschriftenhierarchie: Themenzeilen nutzten `h3` ohne `h2` → jetzt `h2`.
- Sichtbarer Text im Zugriffsnamen: Marken-Link hat `aria-label` „drupalcenter.de, Startseite".
- Fehlende `h1` auf Anmeldung, Frage stellen, Profil: Seitentitel-Block war per Pfad ausgeblendet → überall sichtbar; nur auf Fragenseiten blendet `dc_forum` (`BlockHooks`, Kerneltest) ihn aus, weil dort der Fragentitel die `h1` ist.
- Kontrast: Vertical Tabs (Dunkelmodus) und aktive Tab-Beschriftung (schwarz auf Dunkelblau) → Farben über Design-Tokens.

## Offen / akzeptiert
- `empty-table-header` (minor): Kernmarkup der Mehrfachwert-Feldtabelle im Profilformular (leere `th` für Ziehgriff).
- `heading-order` (moderate): `h4`-Beschriftung in derselben Tabelle (Kernmarkup).
- Ein Versuch, das per `hook_preprocess_table` in der Theme-Datei zu beheben, löste in Drupal 11.5 einen Fehler aus und wurde verworfen.
- Nicht geprüft: Screenreader-Praxistest, Tastaturbedienung manuell, 200 %-Zoom, `prefers-reduced-motion`; automatisierte Tests finden nur einen Teil der Probleme.
