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
- Die Medienbibliothek steht im Editor der Neuigkeiten (`news_html`) bereit; die anderen Textformate haben noch keinen Medienknopf. Wer dort ein Bild will, bleibt beim Bild-Upload des Editors.

## Mobil optimierte Bilder und Einbetten im Editor (Nachtrag 2026-12-21)
- Neues Modul `dc_mediathek`. Es bringt sechs Bildstile mit (`dc_w480`, `dc_w750`, `dc_w1080`, `dc_w1240`, `dc_w1536`, `dc_w1920`): Verkleinern auf die Breite, nie vergrößern, dann Umwandlung nach WebP. Ein Foto mit 330 KB als PNG wiegt in 400 Pixel Breite rund 11 KB.
- Der responsive Bildstil `dc_inhalt` liefert die ersten fünf Größen als `srcset` (die letzte, 1920, ist für die Lightbox) und sagt mit `sizes`, wie breit das Bild dargestellt wird: unter 52rem (832 Pixel) fast volle Breite (`100vw - 2rem`), darüber höchstens 768 Pixel. Das Theme begrenzt Bilder im Anzeigemodus „Im Text“ auf `48rem`, damit die Angabe stimmt. Der Browser wählt selbst, was er braucht. Kleine Bilder bekommen nur die Größen, die es wirklich gibt. Dafür hat `dc_theme` eine Breakpoint-Datei mit einem Bereich für alle Breiten.
- Der Anzeigemodus „Im Text“ (`inhalt`) benutzt den Formatter „Colorbox Responsive“: im Text das passende Bild, in der Lightbox das große (`dc_w1920`), darunter der Alternativtext als Bildunterschrift. Der Standard-Anzeigemodus des Medientyps „Image“ wird auf dasselbe gestellt, damit überall dasselbe herauskommt.
- Im Textformat `news_html` steht der Knopf „Medien“ neben dem Bildknopf. Der Bildknopf muss bleiben: Ohne das Bild-Plugin zeigt CKEditor 5 die `<img>`-Bilder in vorhandenen Artikeln als „HTML-Objekt“ und kann sie beim Speichern verändern. Der Filter „Medien einbetten“ ist an, erlaubt nur Bilder und nur den Anzeigemodus „Im Text“. Das Bild in der Mediathek bleibt die einzige Quelle: Alternativtext, Rechte und Bereinigung der Metadaten gelten damit überall gleich.
- Warum WebP und nicht AVIF: WebP kann jeder aktuelle Browser, es ist schnell zu erzeugen und die GD-Bibliothek im Container kann es. AVIF spart noch etwas, braucht aber deutlich mehr Rechenzeit beim ersten Abruf. Ein späterer Wechsel ist eine Änderung an den vier Bildstilen.
- Die Ableitungen entstehen beim ersten Abruf und liegen dann als Dateien vor (`sites/default/files/styles/`). Je Bild und Größe entsteht eine Datei, bei sechs Stilen also bis zu sechs. Sie lassen sich jederzeit neu erzeugen.
- **Anzeige am Bild wählen:** Es gibt drei Anzeigemodi: „Im Text, ganze Breite“ (höchstens 48 rem), „mittel“ (24 rem) und „klein“ (12 rem). Jeder hat einen eigenen responsiven Bildstil (`dc_inhalt`, `dc_inhalt_mittel`, `dc_inhalt_klein`) mit passendem `sizes`, damit ein kleines Bild auf dem Handy keine große Datei lädt. Im Editor lässt sich die Anzeige über die Leiste am markierten Bild umschalten (`allow_view_mode_override`). Das Theme gibt jedem Medium die Klassen `media--type-…` und `media--view-mode-…` (`templates/media/media.html.twig`); das CSS begrenzt damit die Breite. Die Vorschau im Editor lädt nur Stile aus `ckeditor5-stylesheets`; deshalb gibt `css/ckeditor5-media.css` dieselben Breiten dort vor. Die Regeln müssen spezifischer sein als die des Editors (`.ck-content .drupal-media img` setzt `max-width` und `min-width` auf 100 %).
- Alte Artikel mit eingefügten `<img>`-Bildern bleiben unverändert und funktionieren weiter (Filter `dc_news_lightbox`). Das Skript `scripts/mediathek-umstellen.php` (läuft in `setup-mediathek.sh` mit) stellt eingefügte Bilder in den Neuigkeiten auf Medien um: Das Bild bekommt ein Medium (vorhanden oder neu mit seinem Alternativtext) und die Anzeige richtet sich nach der Breite (ab 600 Pixel ganze Breite, ab 300 mittel, darunter klein). Bildunterschriften bleiben. Andere Textformate sind noch nicht umgestellt, weil sie keinen Medienknopf haben.
- Blazy haben wir nicht gebraucht: Das Nachladen beim Scrollen macht der Browser selbst (`loading="lazy"`, vom Kern gesetzt), und `srcset` mit `sizes` kommt vom Kern-Modul „Responsive Image“. Blazy wäre ein weiteres Modul mit eigenem JavaScript und eigener Drupal-12-Frage ohne Gewinn.

### Warum diese Breiten
Der Browser rechnet: dargestellte Breite in CSS-Pixeln mal Pixeldichte des Geräts, und nimmt die kleinste Datei, die dafür reicht. Die Breiten sind so gewählt, dass gängige Geräte jeweils eine passende Datei finden. Die Gerätewerte sind gerundet und aus dem Gedächtnis zusammengestellt, nicht an den Geräten gemessen; vor einer Änderung der Breiten lohnt ein Blick in die aktuellen Herstellerangaben. Neue Modelle haben meist ähnliche Werte.

| Gerät (Beispiele) | Bildschirm in CSS-Pixeln | Pixeldichte | Bildbreite im Text | Gewählte Datei |
|---|---|---|---|---|
| iPhone SE, ältere Androids | 360 bis 375 | 2x | 720 bis 750 | `dc_w750` |
| Galaxy S25, ähnliche Androids | 360 bis 412 | 3x | 1080 bis 1236 | `dc_w1080` oder `dc_w1240` |
| iPhone 16 und 17, 16 Pro und 17 Pro | 393 bis 402 | 3x | 1179 bis 1206 | `dc_w1240` |
| iPhone Pro Max, Galaxy S25 Ultra | 412 bis 440 | 3x bis 3,5x | 1320 bis 1440 | `dc_w1536` |
| iPad und iPad Air, Galaxy Tab (hochkant) | 768 bis 834 | 2x | höchstens 1536 | `dc_w1536` |
| MacBook Air und Pro, Laptops mit Retina | 1280 bis 1728 | 2x | höchstens 1536 | `dc_w1536` |
| Kleine Fenster, alte Geräte | bis 480 | 1x | bis 480 | `dc_w480` |

Das Bild im Text ist höchstens 768 CSS-Pixel breit, deshalb braucht es auch auf großen Bildschirmen nie mehr als 1536 Pixel. Die Lightbox zeigt das Bild bildschirmfüllend und nimmt `dc_w1920`. Für Retina-Laptops und iPad Pro (bis rund 2100 Pixel Breite) reicht das; ein Original mit mehr Pixeln wird so nicht in voller Größe ausgeliefert, das spart Daten auf dem Handy.
