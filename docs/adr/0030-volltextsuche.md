# ADR-0030: Volltextsuche mit Search API und Datenbank-Backend

Status: akzeptiert (Dev), Ausbau offen · Datum: 2026-12-18

## Kontext
Die Lückenliste ([docs/abgleich-drupalcenter-de.md](../abgleich-drupalcenter-de.md), Punkt 2) nennt die fehlende Suche. Das Forum lebt von Fragen, die schon beantwortet sind; ohne Suche entstehen Dubletten.

Geprüfte Wege:
- **Kernmodul `search`:** ist seit Drupal 11.4 als veraltet (`lifecycle: deprecated`) markiert und entfällt in Drupal 12; das Such-Plugin im Kern (`node_search`) ist nur noch ein Platzhalter, der den Zugriff verweigert. Im Stack getestet: Das Aktivieren ohne Suchseite ließ die **ganze Website mit HTTP 500** antworten (das Theme rief die Route `search.view` auf). Verworfen.
- **Matrix durchsuchen:** In Matrix liegen nur die privaten Benachrichtigungen (Fragetitel und Link), keine Inhalte. Verworfen.
- **Search API mit Solr:** möglich und ohne Datenabfluss, wenn Solr als eigener Container läuft; kostet aber einen zusätzlichen Java-Dienst (Arbeitsspeicher, Pflege). Für den heutigen Umfang nicht nötig.
- **Search API mit Datenbank-Backend (`search_api_db`):** Modul mit Security-Team-Schutz, ≈ 193.000 Sites, kein Zusatzdienst. **Gewählt.**

## Entscheidung
- `drupal/search_api` 1.44 (+ Untermodul `search_api_db`) und das eigene Modul **`dc_search`**, das Server, Index und Ergebnisseite als Konfiguration mitbringt:
  - Server `dc_db` (Datenbank-Backend, Mindestwortlänge 3).
  - Index `dc_content`: Fragen (`question`) und FAQ (`faq`); durchsucht werden Titel (Gewicht 5), Fragetext, FAQ-Antwort und die **Texte der veröffentlichten Antworten** (eigenes Search-API-Plugin `PublishedAnswers`; die eingebaute „umgekehrte Referenz“ filtert nicht nach Kommentar-Status, siehe unten). Nur veröffentlichte Inhalte, Zugriffsprüfung des Kerns (`content_access`), HTML-Filter, Kleinschreibung, Transliteration.
  - Ergebnisseite `/suche` (View `dc_suche`, freies Suchfeld `keys`, Relevanz-Sortierung, 20 Treffer je Seite, Meldung bei keinem Treffer). Die Suchleiste in der Kopfzeile des Themes verweist darauf, sobald `dc_search` aktiv ist.
  - Hook-Klasse `SearchHooks`: Neue, geänderte oder gelöschte Antworten markieren die zugehörige Frage zur Neuindizierung (Search API erkennt das bei abgeleiteten Feldern nicht selbst). Die Aufnahme in den Index erfolgt beim nächsten Cron-Lauf (alle 5 Minuten).
- Einrichtung: `scripts/setup-suche.sh` (idempotent).
- **Solr bleibt ein späterer Austausch des Backends**, ohne Änderung an Index und Ergebnisseite. Der Zeitpunkt hängt am Archivimport ([ADR-0027](0027-altbestand-archiv-import.md)): Der Bestand hat rund 242.000 Beiträge; ob das Datenbank-Backend dann noch schnell genug ist, ist zu messen.

## Geprüft (Dev-Stack)
- Treffer (anonym) für: Titel, Fragetext, Antworttext, FAQ-Titel. Kein Treffer für einen unveröffentlichten Entwurf; Meldung bei unbekanntem Wort.
- Eine neue Antwort wird nach dem Cron-/Indexlauf gefunden.
- **Zurückgehaltene Antworten (Kommentar unveröffentlicht) sind nicht auffindbar.** Der erste Entwurf mit der umgekehrten Referenz von Search API hatte hier eine Lücke: Der Text einer unveröffentlichten Antwort war suchbar und die Frage erschien als Treffer. Das Testskript hat es aufgedeckt, das Plugin `PublishedAnswers` (nur Kommentare mit Status „veröffentlicht“) behebt es; erneut geprüft.
- Suchbegriffe tauchen **nicht** im Ereignisprotokoll auf.
- Die Seite `/suche` und die Kopfzeile antworten mit 200; `setup-suche.sh` ist wiederholbar.

## Datenschutz
- Suchanfragen laufen als GET (`/suche?keys=…`); es gibt kein Suchprotokoll, nginx und Caddy schreiben keine Zugriffsprotokolle (ADR-0023). Der `Referrer-Policy`-Standard `strict-origin-when-cross-origin` gibt die Suchbegriffe nicht an Fremdseiten weiter (es werden ohnehin keine Fremdressourcen geladen).
- Der Index enthält ausschließlich öffentliche Inhalte plus technische Felder (Autor-ID für die Zugriffsprüfung). Er liegt in der Drupal-Datenbank und folgt den Löschwegen der Beiträge; bei Kontolöschung mit Zuordnung zu „Anonym“ werden die Beiträge neu indiziert.
- Im Verarbeitungsverzeichnis und Löschkonzept ergänzt.

## Offen
- **Nach `composer require` den PHP-Container neu starten** (`docker compose restart php`): PHP-FPM hält sonst den alten Autoloader im Opcache, und neue Seiten antworten mit 500 („controller is not callable“). Gilt für jede neue Abhängigkeit.
- Automatisierte Tests (Kernel-Test für Index/Nachindizierung) fehlen; geprüft wurde per Skript im Stack.
- Mehr Relevanz-Feintuning, Filter nach Kategorie, Vorschläge beim Tippen (Search API kann das; hier noch nicht eingerichtet).
- Wird eine Antwort **nachträglich** zurückgezogen (Status auf „unveröffentlicht“), markiert der Hook `comment_update` die Frage zur Neuindizierung; dieser Weg ist nicht gesondert getestet (getestet ist: Antwort von Anfang an unveröffentlicht).
- Messung von Antwortzeit und Indexgröße mit dem Archivbestand.

## Nachtrag: Handbuch in der Suche (2026-12-19)
- Der Index `dc_content` nimmt jetzt auch Handbuch-Beiträge (`guide`) auf: Titel (wie bisher am stärksten gewichtet), Kurzfassung (Gewicht 2) und Text. Die Suchansicht durchsucht beide Felder zusätzlich; ihr Eingabefeld heißt „Fragen, Antworten, FAQ und Handbuch durchsuchen“.
- Unveröffentlichte Beiträge (neu oder nach Änderung durch ein Mitglied in der Prüfung, ADR-0052) bleiben draußen: Statusfilter und Zugriffsprüfung des Index greifen wie bei Fragen.
- `dc_search` hängt deshalb von `dc_handbook` (sowie `dc_forum` und `dc_faq`, die der Index schon vorher brauchte) ab. Bestehende Seiten bekommen Index und Ansicht über `dc_search_update_10001` (setzt den Index zurück, der Wiederaufbau läuft über Cron oder `drush search-api:index`).
- Kernel-Test `SearchKernelTest` (3 Tests): Index kennt Beitragsart und Felder, veröffentlichte Beiträge werden über Kurzfassung und Text gefunden, ein Entwurf nicht, das Update erweitert einen alten Index und die Ansicht. Auf Drupal 11.5 und 12.0.1 grün. Im Browser nicht angesehen, auf der Dev-Seite per Abruf von `/suche` mit einem Beitrag geprüft.
- Nicht enthalten: Kennzeichnung der Trefferart („Handbuch“, „Frage“) in der Trefferliste.
- Die Trefferliste zeigt über dem Titel die Art des Treffers (Inhaltstyp: Frage, FAQ, Handbuch-Beitrag) als kleine Marke, aus dem schon indizierten Feld `type`, ohne Link. Bestehende Seiten bekommen das Feld über `dc_search_update_10002`; zwei weitere Tests prüfen Reihenfolge und Update.

