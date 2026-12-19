# ADR-0037: Usergroups als Raster oder Liste, mit Logos

Status: akzeptiert (Dev) · Datum: 2026-12-19

## Kontext
Die Seite `/usergroups` (ADR-0031) zeigte nur eine einspaltige Textliste. Gewünscht waren eine Rasteransicht neben der Liste und das Logo jeder Usergroup auf der Karte.

## Entscheidung
**Ansichten:** Zwei Ansichten, umschaltbar über zwei Reiter „Raster“ und „Liste“ (Komponente `topic-tabs`). Standard ist das Raster. Der Umschalter sind normale Links (`/usergroups?ansicht=liste`): ohne JavaScript, ohne Cookie, ohne gespeicherte Einstellung, teilbar. Unbekannte Werte fallen auf das Raster zurück. Die Gruppierung nach Land und die Reihenfolge „aktiv zuerst“ bleiben.
- **Raster:** Karten nebeneinander (mindestens 16 rem breit), Logo oben, darunter Name, Aktivität, Quelle und Links.
- **Liste:** eine Zeile je Gruppe: kleines Logo links, Name, Aktivität und Quelle in der Mitte, die Links rechts; auf dem Handy rutschen die Links unter den Namen.

**Logos:**
- Neues Bildfeld `field_ug_logo` am Inhaltstyp `usergroup`: nur PNG, JPG und WebP (**kein SVG**, wegen eingebetteter Skripte), höchstens 512 KB und 1200 × 1200 px, Ablage unter `public://usergroups`.
- Die Karte zeigt eine **lokal ausgelieferte, verkleinerte Fassung** (Bildstil `usergroup_logo`, höchstens 192 px, nie hochskaliert). Es werden keine Logos von fremden Servern eingebunden (Datenschutz: kein Abruf bei Dritten, keine IP-Weitergabe); der Test prüft, dass keine `<img>` auf `http(s)://` zeigt.
- **Ohne Logo** zeigt die Karte eine Kachel mit den Anfangsbuchstaben („Bodensee / Konstanz“ wird BK, Füllwörter wie „Drupal“ und „Usergroup“ zählen nicht) in einem festen Farbton je Gruppe, wie bei den Avataren, in Dunkel und Hell lesbar. Das Logo ist dekorativ (`alt=""`), der Name steht direkt daneben.
- Die Logos der 18 Startdaten sind **nicht** eingetragen. Logos sind Marken- und Urheberrechte der Gruppen; sie werden nur mit Erlaubnis der jeweiligen Usergroup hochgeladen (Hinweis steht am Feld). Die Redaktionsrolle `usergroup_editor` kann sie über das normale Bearbeitungsformular hochladen.
- Update `dc_usergroups_update_10001` aktiviert die Module `file` und `image` auf bestehenden Seiten und legt Feld, Bildstil und Formular-/Anzeige-Einstellungen an, ohne Vorhandenes zu überschreiben.

## Prüfung
10 Kernel-Tests grün (Raster als Standard, Liste per Parameter, Fallback bei unbekanntem Wert und kein ausgeführtes Skript, Initialen, Logo über lokale Bildstil-URL mit leerem `alt` und genau einem Bild, nur sichere Dateitypen, Update auf bestehender Seite idempotent). Im Dev-Stack mit drei Platzhalter-Bildern (selbst erzeugt, keine echten Logos; danach entfernt) in Raster und Liste angesehen, auch auf 375 px.

## Offen
- Echte Logos einholen und eintragen (Erlaubnis der Gruppen, am besten mit Quellenangabe im Feld „Quelle und Stand“).
- Optional: Filter nach Land oder Aktivität, Ansicht merken (nur falls gewünscht und dann ohne Cookie, etwa über die Adresse), Karte der Standorte (nur mit selbst gehosteten Kacheln, sonst Datenabfluss).
- Usergroups sind noch nicht im Suchindex (ADR-0030).

## Nachtrag 2026-12-19: Einleitung
Die Einleitung über der Liste ist an die Beschreibung der User Groups auf drupal.org angelehnt und auf unsere Seite zugeschnitten: Warum Gruppen helfen, Gruppe in der Nähe finden, Termine bei Drupical (externer Link mit `rel="noopener noreferrer"`), Hinweis auf Fachgruppen und Modulgruppen bei drupal.org, und wie eine Gruppe gemeldet wird (Kontaktseite, mit dem einen besten Erreichbarkeitsweg). Die Anmeldung über den Slack-Kontakt von drupal.org übernehmen wir nicht. Test ergänzt (11 Tests, 248 Assertions grün).

Der Verweis auf `drupal-mv.de` bei „Mecklenburg-Vorpommern / Rostock“ ist entfernt, weil die Adresse nicht auf die Gruppe führt (Rückmeldung 2026-12-19). `dc_usergroups_update_10002` entfernt ihn auf bestehenden Seiten; die Gruppe bleibt über groups.drupal.org erreichbar.
