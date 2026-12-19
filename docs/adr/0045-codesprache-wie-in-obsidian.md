# ADR-0045: Codesprache wie in Obsidian (```php)

Status: akzeptiert (Dev) · Datum: 2026-12-19

## Kontext
Die Hervorhebung (ADR-0043) braucht die Sprache des Codeblocks. Im Editor musste man sie über ein Auswahlmenü am Block setzen; das war nicht naheliegend. Gewünscht: wie in Obsidian die Sprache hinter die drei Backticks schreiben, und es passiert.

## Entscheidung
Ein Textfilter `dc_forum_fenced_code` (Textformat `forum_html`, läuft vor der HTML-Prüfung) setzt die Sprache aus dem Text:
- **Zaun:** `` ```php `` in eine eigene Zeile, darunter der Code, darunter `` ``` `` (auch wenn der Editor jede Zeile als eigenen Absatz speichert).
- **Erste Zeile im Codeblock:** Tippt man in CKEditor ``` ein, entsteht (Autoformat) sofort ein Codeblock; schreibt man dort `php` in die erste Zeile, wird das Wort beim Anzeigen als Sprache genutzt und nicht mitgezeigt.
- Erkannt werden php, js/javascript, css, html, xml, twig, yaml/yml, json, bash/sh/shell, sql, apache/htaccess, nginx und diff/patch. Eine im Menü gewählte Sprache hat Vorrang; ein unbekanntes Wort bleibt Code. Der Filter schaltet Skripte nicht frei: danach läuft die normale HTML-Prüfung.
- Ein Hinweis steht unter dem Textfeld der Frage und der Antwort. `dc_forum_update_10008` trägt den Filter und die Hinweise in bestehende Installationen ein.

## Grenzen
- Im Editor selbst bleibt die erste Zeile („php“) sichtbar und die Färbung gibt es erst in der Anzeige. Eine Vorschau im Editor wäre ein eigenes Editor-Plugin.
- Ob das Autoformat von CKEditor beim Tippen von ``` den Block wie erwartet anlegt, ist in der Software vorgesehen, aber hier nicht im Browser durchgespielt; der Filter ist per Test geprüft.
