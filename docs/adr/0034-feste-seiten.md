# ADR-0034: Feste Seiten (Impressum, Datenschutz, Kontakt, Team, Verhaltensregeln, Infos)

Status: akzeptiert (Dev), Inhalte offen · Datum: 2026-12-18

## Kontext
Der Bestand hat feste Seiten (Infos, Team, Verhaltensregeln, Impressum & Datenschutz, Kontakt). Impressum und Datenschutzerklärung sind vor dem Livegang Pflicht. Die Angaben dazu (Betreiber, Anschrift, Kontakt, Hoster, Fristen) kennt nur das Team; erfinden dürfen wir sie nicht. Der Entwurf der Datenschutzerklärung lag bisher nur in `docs/datenschutz/`.

## Entscheidung
- **Modul `dc_pages`** mit Inhaltstyp `static_page` („Infoseite“), Text im eigenen eingeschränkten Format `page_html` (WYSIWYG, Überschriften H2/H3, Links, Listen; keine Skripte) und einer Reihenfolge-Zahl. Das Feld erlaubt nur dieses Format.
- **Sechs Startseiten** mit festen Adressen: `/infos` („Über Drupal Center“), `/verhaltensregeln`, `/team`, `/kontakt`, `/datenschutz`, `/impressum`. Angelegt bei der Installation (`scripts/setup-seiten.sh`), danach pflegt die Redaktion sie in der Oberfläche; ein erneuter Lauf überschreibt nichts.
- **Fußzeile:** Die veröffentlichten Seiten stehen als Navigation „Fußbereich“ unten auf jeder Seite, geordnet nach der Reihenfolge-Zahl.
- **Rolle `page_editor` („Seitenredaktion“):** Seiten anlegen und bearbeiten, Inhaltsübersicht sehen; **nicht löschen** (bleibt der Administration), kein Zugriff auf Konten, Konfiguration oder Module.
- **Datenschutz-Seite** ist der Entwurf aus `docs/datenschutz/datenschutzerklaerung-entwurf.md` als HTML. Ab Livegang gilt der Text auf der Seite; die Datei in `docs/` bleibt Entwurf und Verweis.
- **Platzhalter statt Erfindung:** Jede Lücke trägt fett das Wort `PLATZHALTER` (z. B. „[PLATZHALTER: Anschrift]“), jede Entwurfsseite beginnt mit dem Hinweis „ENTWURF – noch nicht freigegeben“. Das Impressum folgt der Gliederung nach § 5 DDG; ob weitere Angaben nötig sind, prüft das Team mit rechtlicher Beratung.
- **Verhaltensregeln** sind ein kurzer Vorschlag als Ausgangspunkt, kein beschlossener Text; ebenso das Gerüst der Infoseite.
- **Kontakt ohne Formular:** Nur eine E-Mail-Adresse. Ein Formular würde Absenderdaten und Texte auf unserem Server speichern, die eine E-Mail an das eigene Postfach nicht braucht, und bräuchte eigenen Spam-Schutz und eigene Löschfristen.
- **Team nur mit Einwilligung:** Namen stehen nur auf der Seite, wenn die Personen zugestimmt haben; sonst nur die Rollen.

## Vor dem Livegang
`scripts/check-pflichtseiten.sh` listet auf, was offen ist: fehlende oder unveröffentlichte Pflichtseiten (Impressum, Datenschutz) sowie Seiten mit `PLATZHALTER` oder Entwurfshinweis, und endet mit Fehlercode 1, solange etwas offen ist. Dieselbe Prüfung erscheint als Warnung auf der Statusseite (`/admin/reports/status`, „Feste Seiten“). Die Startseiten sind im Entwicklungsstand bewusst veröffentlicht, damit die Fußzeile funktioniert; bei der Veröffentlichung darf nichts offen sein.

## Datenschutz
Es kommen keine neuen personenbezogenen Daten dazu. Namen auf der Teamseite beruhen auf Einwilligung (Art. 6 Abs. 1 lit. a DSGVO). Das Verarbeitungsverzeichnis ändert sich nicht.

## Tests
`PagesKernelTest` (9 Tests, 149 Assertions, grün): sechs veröffentlichte Seiten mit festen Adressen; Seed wiederholbar und lässt redigierte Seiten unangetastet; Fußzeile in der richtigen Reihenfolge ohne unveröffentlichte Seiten; Seite zeigt Entwurfshinweis und Platzhalter; Datenschutz-Seite ohne Markdown-Reste und mit gekennzeichneten Lücken; offene Punkte vollständig und nach Bearbeitung leer; fehlende und unveröffentlichte Pflichtseiten; Statusmeldung Warnung/OK; Rolle ohne Löschrecht, Format ohne Skripte und ohne H1/H4, Feld nur im Seitenformat.
Im Dev-Stack: alle sechs Seiten antworten mit 200, genau eine H1, Fußzeile mit sechs Links in Reihenfolge, die Suche indexiert die Seiten nicht; Testnutzer mit Seitenredaktion: Seite anlegen und `/admin/content` 200, `/admin/people`, `/admin/config`, `/admin/modules`, `/admin/reports/status` 403, bearbeiten ja, löschen nein (Testnutzer entfernt); `check-pflichtseiten.sh` meldet 10 offene Punkte und Exit-Code 1.

## Offen
- Inhalte von Team, Impressum, Datenschutz (Hoster, Mail-Dienstleister, Fristen, Aufsichtsbehörde), Kontakt und der Infoseite; rechtliche Prüfung.
- Cookie-Hinweis: Entwurf sagt, ein Banner sei nicht nötig; vor dem Livegang rechtlich bestätigen.
- Seiten sind nicht in der Suche; bei Bedarf in den Index aufnehmen.
- Infoseiten „Showcase“, „Handbuch“ und News des Bestands sind eigene Punkte der Lückenliste.
