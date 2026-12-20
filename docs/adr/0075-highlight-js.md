# ADR-0075: highlight.js über das Modul highlight_js, vom eigenen Server

Status: akzeptiert (Dev) · Datum: 2026-12-20

## Kontext
Die eigene Code-Hervorhebung (ADR-0043) soll durch das Modul `highlight_js` ersetzt werden. Das Modul lädt highlight.js, clipboard.js und die Farbschemas von cdnjs.cloudflare.com; damit bekäme ein Dritter die IP-Adresse jedes Besuchers.

## Entscheidung
- `drupal/highlight_js` wird genutzt (Textfilter in `forum_html` und `handbook_html`).
- Das Modul `dc_highlight` ersetzt per `hook_library_info_alter` alle externen Dateien: highlight.js 11.9.0 (mit Twig, Apache, Nginx) liegt im Modul, die Farben kommen weiter aus dem Theme, clipboard.js entfällt.
- Ein eigenes Startskript färbt nur Codeblöcke; das Skript des Moduls würde auch den Editor und Code im Fließtext umbauen.
- Ein Kernel-Test stellt sicher, dass keine externe Datei geladen wird.

## Folgen
- highlight.js muss bei Updates von Hand nachgezogen werden.
- `highlight_js` erklärt noch keine Unterstützung für Drupal 12; vor einem Umstieg prüfen.
- Ersetzt Punkt 1 von ADR-0043.
