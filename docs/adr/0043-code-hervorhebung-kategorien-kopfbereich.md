# ADR-0043: Code-Hervorhebung, Kategorieübersicht, Kopfbereich, Tabellen und Antwort-Aktionen

Status: akzeptiert (Dev) · Datum: 2026-12-19

## Kontext
Technische Fragen enthalten Code (PHP, Twig, YAML, Serverkonfiguration). Der Editor erlaubte Codeblöcke, angezeigt wurden sie ungefärbt. Außerdem fehlten eine Übersicht aller Kategorien, ein auffälliger Kopfbereich, lesbare Tabellen (Revisionen) und eine ordentliche Anordnung von „Bearbeiten“ und „Löschen“ bei Antworten.

## Entscheidung
**1. Code-Hervorhebung ohne Fremdbibliothek.** `js/code-highlight.js` färbt `<pre><code class="language-…">` beim Anzeigen: PHP, JavaScript, CSS, HTML und XML, Twig, YAML, JSON, Bash, SQL, Apache, Nginx und Diff. Sprachleiste und Knopf „Kopieren“ je Block. Der Text wird nur als Text eingesetzt (kein `innerHTML`), der Editor bleibt unberührt, nichts wird nachgeladen. Farben stehen in `css/code.css` (dunkel und hell, Kontrast geprüft nach Augenmaß, nicht mit einem Werkzeug). Die Sprachen im Editor-Menü wurden entsprechend erweitert (`dc_forum_update_10006`).
- *Warum nicht Prism.js oder Highlight.js:* Der Umfang ist klein, es gibt keine Abhängigkeit zu pflegen und keine Lizenz- oder Lieferkettenfrage. Preis: weniger genaue Färbung als bei einer ausgereiften Bibliothek (keine Regex-Literale in JavaScript, einfache Heuristiken in CSS und YAML). Wer mehr will, kann später eine lokal gelieferte Bibliothek einsetzen.
- Nicht abgedeckt: Codeblöcke in FAQ-Antworten (das Textformat `faq_html` erlaubt kein `<pre>`).

**2. Kategorieübersicht** `/kategorien` (Menüpunkt „Kategorien“): Karten für die Hauptkategorien mit Bild, Beschreibung, Fragenanzahl und Unterkategorien als Links. Das Bild ist optional (`field_category_image`, PNG, JPG oder WebP bis 1 MB, Bildstil 640 × 360, kein SVG wegen Skriptgefahr); ohne Bild zeigt die Karte eine farbige Grafik mit Anfangsbuchstabe. Die Seitenleiste bleibt. `dc_forum_update_10007`.

**3. Auffälliger Kopfbereich** der Startseite: größere Überschrift, Aurora-Verlauf, „Tropfen aus Licht“, Lichtsäule und Pixelblock, reines CSS, ruhige Bewegung (aus bei „Bewegung reduzieren“). Das Drupal-Logo wird nicht nachgebildet.

**4. Tabellen** (`css/tables.css`): Revisionen und Core-Listen im Theme statt gelb auf hell; aktuelle Revision in der Markenfarbe.

**5. Antworten:** „Bearbeiten“, „Löschen“ stehen inline rechts in der Kopfzeile der Antwortkarte.

## Zu klären
- Comment Mover (Antworten zwischen Fragen verschieben, Antwort zu Frage machen) ist gewünscht; das Modul erklärt Unterstützung für Drupal 10 und 11, noch nicht ausdrücklich für 12. Installation per Composer braucht eine Freigabe.
- Veranstaltungen nach dem Vorbild des Rezepts `drupal/events` (Inhaltstyp mit Beginn und Ende, Ansichten „Kommend“ und „Vergangen“); das Rezept braucht Smart Date, Add Content By Bundle und Pathauto, wir würden den Kerntyp Datumsbereich nutzen.
- Farbvarianten und Theme-Umschalter (wie bei Dracula Pro).

## Folgen und Tests
- `dc_forum`: neuer Test für die Kategorieübersicht (Karten, Zähler, Unterkategorien, Bildfeld wiederholbar anlegen) und für die Codesprachen. Hervorhebung im Browser mit Beispielen aller Sprachen geprüft (dunkel und hell), kein automatisierter JavaScript-Test.
- Nicht geprüft: Tabellen- und Antwort-Aktionen im Browser als angemeldetes Mitglied (nur Markup), Handyansicht.
