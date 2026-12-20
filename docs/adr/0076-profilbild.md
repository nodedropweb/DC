# ADR-0076: Freiwilliges Profilbild mit user_menu_avatar

Status: akzeptiert (Dev) · Datum: 2026-12-20

## Kontext
Mitglieder sollen ein eigenes Bild zeigen können. Bisher gibt es nur Initialen.

## Entscheidung
- Standardfeld `user_picture` (freiwillig, höchstens 2 MB und 512×512). Kein Gravatar, keine externen Bilder; ohne Bild bleiben die Initialen.
- Die Kopfzeile holt das Bild über den Dienst von `drupal/user_menu_avatar`. Das Kontomenü bleibt beim Text, sonst stünden Bild und Name doppelt da.
- Beim Speichern wird das Bild neu kodiert, damit EXIF-Daten wie der Aufnahmeort verschwinden.

## Folgen
- Das Bild liegt im öffentlichen Dateiverzeichnis; das steht in der Feldbeschreibung und gehört in die Datenschutzerklärung.
- `user_menu_avatar` unterstützt Drupal 12 noch nicht; `dc_profile` ist bis dahin auf Drupal 11 begrenzt.
