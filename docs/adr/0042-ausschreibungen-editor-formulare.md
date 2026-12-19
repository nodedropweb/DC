# ADR-0042: Ausschreibungen, Editor in Themefarben, Formulare im Frontend-Theme

Status: akzeptiert (Dev) · Datum: 2026-12-19

## Kontext
Interessierte, die Entwickler für ihr Drupal-Projekt suchen, sollen das ausschreiben können. Außerdem sahen Antwortfeld und Beitragsformulare nicht nach dem modernen Theme aus: Beitragsformulare liefen im Admin-Theme, und der Editor trug die Standardfarben.

## Entscheidung
**1. Inhaltstyp „Ausschreibung“** (Modul `dc_tenders`). Felder: Art (Migration auf Drupal 12 oder neuer, Neubau oder Erweiterung, Sonstiges), bisherige Drupal-Version (7 bis 11, nur bei Migration, Pflicht per Formularprüfung), Beschreibung (Editor), aktueller Technik-Stack, Hoster, SSH-Zugang (ja, nein, unbekannt), Verwaltungsoberfläche (keine, Plesk, cPanel, anderes, unbekannt), Budget (Freitext), Kontaktmöglichkeiten und Stand (offen oder vergeben).
- **Kontaktangaben** sehen nur angemeldete Mitglieder (Recht `view tender contact`), nie Gäste und nie in Listen: Schutz vor Adresssammlern. Die Ausschreibung warnt, keine Zugangsdaten zu nennen.
- **Wer ausschreiben darf:** angemeldete Mitglieder (anlegen, eigene ändern und löschen). Die Rechte setzt `hook_install`.
- **Anzeige:** Seite `/ausschreibungen` (offene, veröffentlichte, neueste zuerst, 20 pro Seite) und Block „Offene Ausschreibungen“ in der neuen Theme-Region `sidebar_second` (rechte Spalte, die fünf neuesten, Knopf zum Ausschreiben oder Anmelden). Der Block erscheint nicht auf Formularen, Administration und Anmeldeseiten. Eintrag „Ausschreibungen“ in der Hauptnavigation, Komponente `dc_theme:tender-card` (normal und kompakt).
- Vergebene oder zurückgezogene Ausschreibungen (Stand „vergeben“) verschwinden aus Seite und Block.

**2. Editor in den Farben des Themes.** Frage, Antwort und Ausschreibungstext nutzen jetzt CKEditor 5 (`forum_html`: Überschrift 3 und 4, fett, kursiv, Code, Codeblock mit PHP, JavaScript, CSS, HTML, XML, Diff, Link, Listen, Zitat). `css/editor.css` setzt die Editor-Variablen auf die Tokens des Themes, dunkel und hell. Das Textformat erlaubt dafür `<code class="language-*">`.

**3. Beitragsformulare im Frontend-Theme.** `node.settings.use_admin_theme` ist aus, damit Fragen, Antworten und Ausschreibungen im Look der Seite entstehen; `css/forms.css` stylt Felder, Auswahl, Fieldsets, Aktionen. Das Modul ThemeKey ist dafür nicht nötig: die Kernoption genügt, und es gibt keine weitere Abhängigkeit zu pflegen.

**4. Logo.** Neben der Wortmarke steht ein Symbol, das das Team als Datei geliefert hat (eingebettet, nicht nachgeladen), mit ruhiger Bewegung (Schweben, Wackeln beim Überfahren; aus bei „Bewegung reduzieren“). Das offizielle Drupal-Logo (der Tropfen) ist eine Marke der Drupal Association und wird bewusst nicht verwendet.

## Zu klären
- **Marken- und Nutzungsrecht des Symbols:** Die gelieferte Datei trägt die Bezeichnung „Drupal“ und zeigt eine Drupal-Figur. Herkunft und Lizenz der Datei sowie die Markenrichtlinie der Drupal Association muss das Team vor dem Livegang prüfen; bis dahin ist das Symbol ein Platzhalter.
- Moderation von Ausschreibungen (melden, ausblenden) läuft über die vorhandene Moderationsrolle; eine eigene „Melden“-Funktion fehlt noch.

## Folgen und Tests
- `dc_tenders`: 8 Tests, 132 Assertions grün (Felder, Liste, Kontaktschutz, Block, Formularprüfung, Installation).
- `dc_forum`: 42 Tests, 988 Assertions grün; `dc_forum_update_10005` legt Editor an, ergänzt das Textformat und schaltet die Admin-Themes für Beitragsformulare ab (wiederholbar).
- Dev-Stack: Formulare für Frage, Ausschreibung und FAQ erscheinen im Frontend-Theme mit Editor; rechte Spalte und Tropfen im Browser geprüft (dunkel, 1440 px). Hell und Handy nicht geprüft, Editor-Oberfläche im Browser nicht angesehen (nur ausgeliefert und Schema geprüft).
