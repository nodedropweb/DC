# ADR-0044: Comment Mover für die Moderation, eigene Grafiken für Kategorien und Kopfbereich

Status: akzeptiert (Dev) · Datum: 2026-12-19

## Kontext
Die Moderation braucht Werkzeuge, um Antworten zur passenden Frage zu verschieben oder aus einer Antwort eine eigene Frage zu machen. Kategoriekarten und Kopfbereich brauchten Bilder, die zum Drupal-Look passen, ohne das offizielle Logo zu verwenden und ohne externe Quellen.

## Entscheidung
**1. Comment Mover** (`drupal/comment_mover`, Entwicklungszweig `2.0.x-dev`) ist installiert und aktiv. Antworten tragen jetzt die Aktionen „Cut“ und „Paste“ (Ausschneiden, Einfügen) neben „Bearbeiten“ und „Löschen“. Zugriff: Recht „Kommentare verwalten“, also nur Moderation.
- Die letzte Version (`2.0.0-alpha1`) verlangt Drupal 9 oder 10 und lässt sich unter Drupal 11 nicht installieren; die Info-Datei des Entwicklungszweigs erlaubt `^10 || ^11`. Das Modul ist deshalb **nicht stabil** und im Composer-Lock auf einen Commit festgelegt.
- **Build-Folge:** Entwicklungsversionen holt Composer per Git. Wer Images baut, braucht dort `git` oder wartet auf eine Veröffentlichung.
- **Offen:** Die Oberfläche steht noch auf Englisch („Cut“, „Paste“); Kompatibilität mit Drupal 12 ist nicht erklärt. Ob wir Korrekturen an den Autor zurückgeben (Patch oder Merge Request auf drupal.org), entscheidet das Team, sobald die Praxis zeigt, was fehlt.

**2. Grafiken.** Sechs Kartengrafiken (je eine pro Farbindex) und eine Kopfgrafik als eigene SVG-Dateien im Theme (`images/art/`), ohne externe Quelle, in den Vereinsfarben nach dem Farbschema von Drupal DE (Navy #12285F, Rot #F46351, Gelb #FFC423) als Farbfelder mit einer allgemeinen Tropfenform. Der Kopfbereich ist in Hell und Dunkel navyblau mit weißer Schrift und gelben Knöpfen. Die Kopfgrafik folgt der vom Team gelieferten Vorlage des Drupal e.V. (Ring in Gelb, Rot und Weiß statt Navy, dazu der Drupal-Tropfen mit Gesicht, ohne Hintergrund), nachgezeichnet als SVG aus der vom Team gelieferten Symboldatei. **Markenrecht:** Der Tropfen ist das Drupal-Zeichen (Marke der Drupal Association), der Ring gehört zum Auftritt des Drupal e.V. Ob Drupal Center beides so führen darf, bestätigt der Verein; bis dahin ist die Grafik ein Platzhalter. Seit ADR-0046 steht sie nicht mehr als Datei, sondern eingebettet in `components/hero/hero.twig` und wird über CSS-Variablen gefärbt. Ein hochgeladenes Kategoriebild hat Vorrang.

## Stand der Markierungen und Abzeichen
- Antworten kann der Fragesteller als Lösung akzeptieren (Frage gilt dann als gelöst); die Community bewertet mit +1 und −1; fünf Abzeichen werden aus Zahlen berechnet (nicht gespeichert).
- Nicht vorhanden: Markierung durch die Moderation, Entzug der Akzeptanz durch Dritte, Abzeichen mit Stufen, Übersichtsseite der Abzeichen. Das Modul Flag wurde nicht installiert, weil es je Markierung speichert, wer sie gesetzt hat; das steht im Widerspruch zu „nur Summen, keine Einzelvotes“.

## Folgen und Tests
- Im Dev-Stack: Seiten laufen (HTTP 200), Cut und Paste erscheinen für `admin` an der Antwort. Der Ablauf Ausschneiden und Einfügen selbst ist nicht ausprobiert. Kein Kernel-Test für das fremde Modul.
- Grafiken im Browser angesehen (dunkel); hell und Handy nicht.
