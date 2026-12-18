# ADR-0033: Drupal-Version an der Frage, mit Filter in der Themenliste

Status: akzeptiert (Dev), Feinschliff offen · Datum: 2026-12-18

## Kontext
Im Themenformular von drupalcenter.de wählt man die Drupal-Version; die Startseite hat einen Block „Forenthemen mit Version“ (Lückenliste Punkt 6). Bei Fragen zu Drupal ist die Version oft entscheidend für die richtige Antwort, und Antworten zu Drupal 7 helfen bei Drupal 11 selten.

## Entscheidung
- **Feld `field_drupal_version`** an der Frage (Listenfeld, ein Wert, **optional**): Drupal 11, 10, 9, 8, 7, „Älter als Drupal 7“. Wer keine Angabe macht, lässt es leer. Die Liste steht in der Feldkonfiguration (neue Version = ein Eintrag im Feld), nicht im Code.
- **Formular:** Auswahlfeld zwischen Kategorie und Text.
- **Anzeige:** Die Version steht in der Meta-Zeile der Fragenseite („Kategorie · Drupal 11 · Autor · Datum“) und als Marke in der Themenzeile.
- **Filter:** Eine zweite Umschaltleiste „Nach Drupal-Version filtern“ (Alle Versionen, 11, 10, …) in der Themenliste und auf den Kategorieseiten. Sie lässt sich mit dem Filter Neu/Unbeantwortet/Gelöst/Top und mit der Kategorie kombinieren; der Parameter `v` bleibt beim Umschalten erhalten. Unbekannte oder fehlerhafte Werte (auch Listen als Parameter) werden ignoriert, die Abfrage ist parametrisiert.
- **Vorhandene Installationen:** Update `dc_forum_update_10002` legt Feld und Anzeige an. Bestehende Fragen haben keine Angabe und erscheinen unter „Alle Versionen“.
- Die Komponente `topic-tabs` hat dafür die Eigenschaft `label` (Beschriftung für Screenreader), die Leiste der Versionen verwendet sie.

## Nicht übernommen
- **Der Block „Forenthemen mit Version“** der Startseite: Er entspricht der gefilterten Themenliste. Die Startseite von DC ist die Themenliste selbst; Blöcke dazu folgen mit den Startseiten-Blöcken der Lückenliste.
- **Version in der Suche:** Das Feld ist nicht im Suchindex; ein Filter in `/suche` ist beim offenen Punkt „Filter nach Kategorie“ (ADR-0030) mitzudenken.
- **Pflichtfeld:** Bewusst nicht, die Hürde beim Fragenstellen soll klein bleiben. Wenn die Praxis zeigt, dass die Angabe oft fehlt, kann sie zur Pflicht werden.

## Datenschutz
Die Version ist eine technische Angabe zur Frage und kein personenbezogenes Datum. Das Verarbeitungsverzeichnis ändert sich nicht.

## Tests
`ForumKernelTest` (29 Tests, 663 Assertions, grün). Neu: Versionen kommen aus der Feldkonfiguration; Filter nach Version, kombiniert mit Kategorie; leerer Filter heißt kein Filter; Marke und beide Umschaltleisten behalten Filter und Version; unbekannte Werte (`abc`, `12`, SQL-Muster, Liste) werden ignoriert; Fragenseite zeigt die Version nur, wenn gesetzt; Update legt das Feld auf einer bestehenden Seite an und ist wiederholbar.
Im Dev-Stack: Update lief durch; mit drei Testfragen (Drupal 10, Drupal 7, ohne Angabe) zeigte `/fragen` ohne Filter alle drei, `?v=10` und `?v=7` jeweils eine, `?v=11` keine, die Kategorie Views mit `v=10` eine; Marke und Meta-Zeile erscheinen, die Suche findet die Fragen weiter. Die Testfragen sind gelöscht.

## Offen
- Filter nach Version in der Suche.
- Reihenfolge und Umfang der Liste (z. B. 12 aufnehmen, 7 und älter zusammenfassen) mit der Community klären.
- Beim Import aus dem Bestand: Zuordnung der dortigen Versionsangabe auf diese Werte.
