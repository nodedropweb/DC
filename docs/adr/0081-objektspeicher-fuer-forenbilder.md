# ADR-0081: Objektspeicher für Bilder aus dem Forum (Test mit Garage und s3fs)

Status: Test, noch nicht angenommen · Datum: 2026-12-21

## Kontext
Im Forum (Fragen und Antworten) gibt es bisher nur Bilder per Link von fremden Adressen (ADR-0065). Eigene Uploads von Mitgliedern würden Speicher auf dem Server belegen. Gewünscht ist, die Dateien außerhalb des Servers abzulegen, ohne Daten an Anbieter zu geben, denen wir nicht vertrauen (Privacy by Design). Google Drive scheidet aus (kein Objektspeicher, Anbieter außerhalb der EU). MinIO war als Stellvertreter im Test vorgesehen, die Images sind aber nicht mehr abrufbar (`quay.io/minio/minio` antwortet mit 401, `minio/minio` auf Docker Hub gibt es nicht mehr).

## Entscheidung (zum Testen)
- **Technik:** Das Modul `drupal/s3fs` stellt ein Dateisystem-Schema `s3://` bereit. Dateien aus dem Editor-Upload des Forums gehen nach `s3://forum/`. Die Mediathek der Redaktion (ADR-0080) bleibt auf dem lokalen Dateisystem.
- **Speicher im Test:** Garage (`dxflrs/garage:v2.0.0`, freie Software aus Frankreich, ein Knoten, ein Binärprogramm von rund 12 MB) als Container im Compose-Stack, nur mit dem Profil `objects`. Garage und s3fs sprechen das S3-Protokoll. Für einen echten externen Anbieter ändern sich nur Adresse, Bucket und die beiden Schlüssel.
- **Netz:** Garage hängt allein im internen Netz `objects` (ohne Internetzugang). Dort sind nur `php`, `cron` und der Proxy.
- **Auslieferung:** Der Proxy (Caddy) reicht unter `/<Bucket>/` nur lesende Abfragen (GET, HEAD) an die Website-Schnittstelle von Garage weiter. Schreibende Methoden bekommen 405, eine Liste der Dateien gibt es nicht (404). Die Bilder tragen so dieselbe Adresse wie die Seite.
- **Geheimnisse:** `garage_rpc_secret` und `garage_admin_token` erzeugt `scripts/init-secrets.sh`. Die S3-Schlüssel (`s3_access_key`, `s3_secret_key`) legt `scripts/setup-objektspeicher.sh` an und liest `settings.php` aus den Docker-Secrets.
- **Einrichtung:** `scripts/setup-objektspeicher.sh` startet Garage, legt Plan, Bucket (`forum-bilder`, Höchstgröße 20 GiB), Schlüssel und Website-Zugriff an, stellt s3fs ein und schaltet den Bild-Upload im Editor des Forums ein (`scripts/objektspeicher-forum.php`). Mehrfach ausführbar.
- **Forenbilder:** Im Textformat `forum_html` gibt es den Knopf „Bild vom Computer hochladen“ (höchstens 5 MB, 4000 Pixel). Der Filter `dc_mediathek_responsive_image` macht aus dem Bild ein `img` mit `srcset` und `sizes` aus den Bildstilen `dc_w480` bis `dc_w1536` (WebP) und Nachladen beim Scrollen, so wie bei Bildern aus der Mediathek (ADR-0080).
- **Privacy:** `MetadataCleaner` (ADR-0080) entfernt Ortsdaten und andere Metadaten auch bei Dateien im Objektspeicher. `file.settings:make_unused_managed_files_temporary` ist an, damit ein Bild verschwindet, wenn kein Beitrag es mehr benutzt (nach der Wartezeit von 6 Stunden räumt Cron auf).

## Gemessen im Test (Teststack, 2026-12-21)
- Eine Datei mit JPEG-Ortsdaten, über den Editor hochgeladen, liegt ohne Ortsdaten im Speicher (37155 auf 37030 Byte) und wird über den Proxy mit 200 ausgeliefert.
- Bildstile für Dateien im Speicher werden beim ersten Abruf erzeugt (Weiterleitung auf die fertige WebP-Datei, 200).
- Beim Löschen einer Datei verschwinden das Original und alle Ableitungen aus dem Speicher; über den Proxy 404.
- Schreibender Zugriff über den Proxy: 405. Liste des Buckets: 404.
- Ohne die Einstellung `make_unused_managed_files_temporary` blieb ein Bild nach dem Löschen der Frage bestehen und öffentlich lesbar. Das war ein Datenschutz-Fehler im Standard und ist jetzt behoben.

## Folgen und offene Punkte
- **Drupal 12:** `drupal/s3fs` 3.13 erlaubt Drupal 11.4.3 bis unter 11.6, nicht Drupal 12. Eintrag im Drupal-12-Bericht.
- **Echter Anbieter:** Noch nicht gewählt. Er müsste in der EU liegen, es braucht einen Vertrag zur Auftragsverarbeitung und einen Eintrag in der Datenschutzerklärung. Ohne Anbieter bliebe Garage auf dem eigenen Server und spart dort keinen Platz.
- **Rechte und Missbrauch:** Wer das Textformat `forum_html` benutzen darf (heute jedes angemeldete Mitglied), darf Bilder hochladen. Offen sind eine Beschränkung (zum Beispiel erst nach einem Abzeichen), eine Meldefunktion und der Umgang mit Rechtsverletzungen. Grenzen im Test: 5 MB je Datei, 20 GiB je Bucket.
- **Alternativtext:** Hochgeladene Bilder im Forum haben nur den Alternativtext, den das Mitglied eingibt; ein Pflichtfeld wie bei der Mediathek gibt es dort nicht.
- **Lauf:** Jeder Abruf eines Bildstils geht zuerst über Drupal (Weiterleitung auf die Datei); `redirect_styles_ttl` steht auf 86400, damit der Browser das einen Tag merkt.
- **Nicht getestet:** Einrichtung über das Release-Image und `scripts/deploy.sh`, ARM, Sicherung des Speichers (`scripts/backup.sh` sichert Garage nicht), Lastverhalten.
- **Lightbox im Forum:** Es gibt sie für hochgeladene Bilder noch nicht.
