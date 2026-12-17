# ADR-0026: WYSIWYG-Editor (CKEditor 5) für die FAQ

Status: akzeptiert · Datum: 2026-12-17

## Entscheidung
Das Textformat `faq_html` bekommt den Kern-Editor CKEditor 5 (`editor.editor.faq_html`). Toolbar: Überschrift (h3/h4), Fett, Kursiv, Code, Link, Aufzählung, Nummerierung, Zitat, Rückgängig/Wiederholen. Keine Bilder, keine Uploads, keine Tabellen.

## Begründung
- Kernmodul, keine zusätzliche Abhängigkeit; Redakteure der Rolle `faq_editor` brauchen kein HTML.
- Datenschutz: CKEditor 5 wird aus dem Kern ausgeliefert. Im Browser-Test (Seite „FAQ hinzufügen“) gingen **keine Anfragen an Fremdserver** hinaus.
- Die erlaubten Tags (`filter_html`) sind auf das beschränkt, was die Toolbar erzeugt; Drupal prüft diese Übereinstimmung (Kerneltest validiert Editor und Format).

## Folgen
- `filter_autop` entfällt (mit CKEditor 5 nicht kombinierbar); `cite`, `dl/dt/dd` und `hreflang` sind nicht mehr erlaubt. Absätze stehen jetzt als `<p>` im Text.
- Bestehende Installationen: `drush updb` (`dc_faq_update_10001`) aktiviert `editor`/`ckeditor5` und übernimmt Format und Editor. Eine bereits gespeicherte FAQ ohne `<p>` wird dann ohne Absätze angezeigt und muss einmal im Editor gespeichert werden.
- Geprüft im Browser (SQLite-Smoke-Site): Editor lädt, Fettschrift wird gespeichert und angezeigt.
