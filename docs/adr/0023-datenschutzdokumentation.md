# ADR-0023: Datenschutzdokumentation und Code-Korrekturen aus der Datenerhebung

Status: akzeptiert · Datum: 2026-12-17

## Kontext
Privacy by Design ist verbindlich (Auftrag). Für den Betrieb braucht es ein Verarbeitungsverzeichnis, ein Löschkonzept, Betroffenenabläufe, TOMs, eine Datenschutzerklärung und eine DSFA-Prüfung. Die Dokumente sollen belegbar sein, nicht geraten.

## Entscheidung
- Dokumente unter `docs/datenschutz/` (Index dort). Sie beschreiben nur, was im Code/Konfiguration belegt oder im Docker-Lauf geprüft ist; alles andere steht als **offen** darin.
- Bei der Bestandsaufnahme gefundene Lücken wurden **im Code** geschlossen statt nur dokumentiert:
  1. Drupal speichert pro Kommentar die IP-Adresse (`hostname`) → wird beim Speichern geleert (`comment_presave`).
  2. nginx schrieb Zugriffsprotokolle mit Client-IP → `access_log off`.
  3. Stimmen gelöschter Konten blieben mit verwaister Nutzer-ID → werden auf Konto 0 anonymisiert (Summen bleiben), Cache-Tags invalidiert.
  4. Kein Weg für Auskunft/Export → `UserDataExporter` und `drush dc:user-export <uid>` (JSON).
- Standard bei Kontolöschung: Beiträge dem Konto „Anonym“ zuordnen (`--reassign-content`), damit Threads lesbar bleiben; vollständiges Löschen auf Wunsch.

## Folgen / offen
Hoster/Mail-Anbieter samt AV-Verträgen, Backup-Fristen, Inaktivitäts-Löschung, Matrix-Kontolöschung (Synapse-Admin-API, ungetestet), Push-Queue-Reste, Token-Laufzeiten der OAuth-Clients, Verantwortlicher/Impressum, juristische Prüfung. Die Ablaufbeschreibungen für Löschung per Drush wurden an der Drush-Quelle geprüft, aber nicht im Stack ausgeführt.
