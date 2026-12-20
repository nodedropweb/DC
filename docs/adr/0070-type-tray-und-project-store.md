# ADR-0070: Type Tray und Project Store für zwei Verwaltungsseiten

Status: akzeptiert (Dev) · Datum: 2026-12-20

## Kontext
"Inhalte hinzufügen" (`/node/add`) listet acht Inhaltstypen ungeordnet. "Erweitern" (`/admin/modules`) soll das eigene Modul Project Store bekommen.

## Entscheidung
- **Type Tray 1.3.2** gruppiert die Inhaltstypen in "Fragen und Wissen", "Community" und "Redaktion und Seiten", mit deutschen Beschreibungen für die Listenansicht. Weil `node.settings:use_admin_theme` aus ist, erscheint die Seite auch für Mitglieder im Site-Theme; die Farben dafür setzt `dc_theme/css/type-tray.css`. Jeder Inhaltstyp hat ein eigenes quadratisches Icon (`dc_theme/images/types/`), Farbe je Gruppe. Die Verweise auf vorhandene Inhalte sind geleert, weil Mitglieder die Inhaltsliste nicht öffnen dürfen.
- **Project Store 1.0.0** (drupal.org/project/project_store) gestaltet "Erweitern" und "Deinstallieren" (`style_extend_pages`) und bringt `/admin/modules/store` mit.
- Einrichtung über `scripts/setup-verwaltung.sh` (wiederholbar). Fehlende deutsche Texte stehen in `dc_de` (`update_10004`).

## Seite "Inhalt" und Seitenleiste
- `/admin/content` ist die View `content` des Node-Moduls, ergänzt um einen Filter nach Autor und deutsch beschriftet.
- Die Seitenleiste des Kernmoduls Navigation folgt im Site-Theme dem gewählten Farbschema (`dc_theme/css/navigation.css`). Seiten im Verwaltungs-Theme behalten dessen Farben.

## Datenschutz
- Type Tray sendet nichts nach außen. Als Favorit markierte Inhaltstypen speichert es je Konto-ID in der Datenbank; beim Löschen eines Kontos bleibt dieser Eintrag stehen (nur Kennungen von Inhaltstypen).
- Project Store ist nur für Konten mit "Module verwalten" sichtbar. Der Server fragt öffentliche Projektdaten bei drupal.org ab. Vom PB Translation Hub (`pb.drupaltutorials.de`) holt er deutsche Modultexte und gesendet werden Modulnamen und Sprachcode; lädt ein Bild eines Maintainers nicht, meldet er dessen Benutzernamen und Bildadresse.
- Der Browser der Verwaltung lädt Bilder (Logos, Screenshots, Personen) direkt von drupal.org beziehungsweise von der Adresse, die drupal.org oder der Hub nennt. Besucher der Seite sind nicht betroffen.
- Die **Suche beim Hub** bleibt an: Sie sendet Suchwörter, Filter, Sprache und die Core-Version. Ohne sie funktionieren die Standardfilter nicht und die Startseite des Stores zeigt nur eine Fehlermeldung.
- Abweichend von der Voreinstellung des Moduls sind die **Bewertungen** (senden eine zufällige Site-ID) ausgeschaltet. Einschalten: Konfiguration › Entwicklung › Project Store.

## Installieren aus der Oberfläche
Das Modul kann mit dem Core-Modul Package Manager (experimentell) Projekte per Composer herunterladen und aktivieren. Das bleibt aus (`allow_ui_install: false`, Package Manager nicht aktiviert): Code kommt nur über `composer.json`/`composer.lock` ins Release (ADR-0038), eine Installation aus der Oberfläche ginge beim nächsten Deploy verloren.

## Drupal 12 (Stand 2026-12-20)
- Project Store: freigegeben (`^11.2 || ^12`).
- Type Tray: **nicht** freigegeben (1.3.2: `^9.2 || ^10 || ^11`, Entwicklungszweig: `^10 || ^11`). Das Issue 3604381 ist offen. Damit kommt Type Tray zur Liste der fremden Module, die den Wechsel aufhalten (ADR-0055).

## Folgen
- Project Store ist nicht von der Drupal-Sicherheitsrichtlinie abgedeckt ("not covered"); Updates und Meldungen selbst im Blick behalten. Seine Projektseite nennt es ein Konzept und empfiehlt für Produktivseiten den Project Browser.
