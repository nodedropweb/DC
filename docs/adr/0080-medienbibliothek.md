# ADR-0080: Medienbibliothek für lokale Bilder, Lightbox mit Colorbox

Status: akzeptiert · Datum: 2026-12-20

## Kontext
Bilder der Redaktion (Neuigkeiten, Logos der Usergroups) lagen als lose Dateien im öffentlichen Dateiverzeichnis. Wiederverwenden, Alternativtexte pflegen und Aufräumen ging nur über die Beiträge selbst. Mitglieder dürfen weiterhin nur Links auf fremde Bilder setzen, hochladen sollen sie nicht (ADR-0065).

## Entscheidung
- Wir schalten die Medienbibliothek des Kerns ein (`media`, `media_library`) und benutzen das Core-Rezept „Image media type“. Es gibt genau einen Medientyp, „Image“, nur für **lokale** Bilder (PNG, JPG, GIF, WebP).
- Kein Medientyp für Fremdquellen (kein Remote-Video, kein Audio). Fremde Videos und Bilder bleiben Links im Beitrag mit Klick zum Laden (ADR-0052, ADR-0065).
- `standalone_url` ist aus: Es gibt keine eigene Seite je Medium.
- Sehen darf jeder, anlegen und verwalten nur die Redaktionsrollen (`news_editor`, `page_editor`, `faq_editor`, `usergroup_editor`, `moderator`).
- **Lightbox:** Das Modul `drupal/colorbox` öffnet Bilder aus der Medienbibliothek beim Anklicken groß über der Seite. Der Formatter „Colorbox“ ist für den Medientyp „Image“ eingestellt (großes Bild, Alternativtext als Bildunterschrift, Bilder einer Seite als Galerie). Die JavaScript-Bibliothek `turbojettechnologies/colorbox` 1.7.0 kommt über Composer in `web/libraries/colorbox` und wird vom eigenen Server geladen, nichts von einem CDN.
- **Aussehen:** `dc_theme/css/colorbox.css` gibt der Lightbox das Aussehen des Themes (Farben, Ränder, Rundungen aus den `--dc-*`-Werten, runde Knöpfe aus Text statt der Bilddatei des Moduls). Es hängt per `libraries-extend` am Colorbox-Stil „default“ und wird nur geladen, wenn Colorbox auf der Seite ist. Das Subtheme `dc_eu` erbt es.
- **Neuigkeiten:** Der Filter `dc_news_lightbox` im Textformat `news_html` macht eigene Bilder in Artikeln anklickbar.
- `scripts/setup-mediathek.sh` richtet das ein und liest vorhandene Bilder ein (`scripts/mediathek-einlesen.php`). Das läuft mehrfach ohne Schaden. Der Alternativtext kommt aus dem Beitrag, in dem das Bild vorkommt.

## Folgen
- Bilder haben nun einen Pflicht-Alternativtext und lassen sich an einer Stelle finden.
- Die Rezept-Module `views` und `path` sind dafür nötig und werden mit eingeschaltet.
- Hochgeladene Fotos können Ortsdaten (EXIF) enthalten, und Drupal entfernt sie nicht. Deshalb entfernt `dc_media` (`MetadataCleaner`, Hook `file_presave`) bei jedem neuen JPEG und PNG die Metadaten: EXIF, XMP, Kommentare, Textblöcke. Nur die Drehung bleibt als kleiner EXIF-Block erhalten, die Bilddaten werden nicht neu berechnet. WebP und GIF bleiben unverändert (sie tragen selten Ortsdaten, sind aber nicht geprüft). Bereits vorhandene Dateien werden nicht rückwirkend bereinigt.
- SVG ist nicht erlaubt.
- **Drupal 12:** `drupal/colorbox` 2.2.1 erlaubt nur Drupal 10.2 bis 11 (`^10.2 || ^11`). Für Drupal 12 gibt es ein Ticket mit automatischen Korrekturen ([#3594894](https://git.drupalcode.org/project/colorbox/-/work_items/3594894)). Bis dahin ist das Modul ein weiteres Hindernis für die Umstellung (siehe [Bericht](../drupal-12-bericht.md)).
- Die Bibliothek stammt aus einem GitHub-Archiv (Paketquelle im Composer-Paket des Moduls, in unsere `composer.json` übernommen). `composer install` holt sie beim Bau mit; `web/libraries/` selbst liegt nicht im Repository.
- Noch offen: das Einfügen aus der Medienbibliothek in die Texteditoren (CKEditor) der Formate.
