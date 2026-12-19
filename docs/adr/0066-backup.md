# ADR-0066: Verschlüsselte Sicherung

Status: akzeptiert · Datum: 2026-12-19

## Entscheidung
- `scripts/backup.sh` sichert beide Datenbanken, Dateien, Synapse-Daten und `secrets/`, jeweils direkt verschlüsselt mit einem öffentlichen GPG-Schlüssel. Der private Schlüssel liegt nicht auf dem Server.
- Entbehrliche Daten mit IP-Adressen bleiben draußen. Aufbewahrung 14 Tage.
- `scripts/backup-pruefen.sh` spielt eine Sicherung in Wegwerf-Datenbanken ein.

## Folgen
- Verlust des privaten Schlüssels macht alle Sicherungen unbrauchbar.
- Offen: Kopie auf einen zweiten Rechner, Meldung bei Ausfall, Probe auf einem neuen Server. Anleitung: `docs/backup.md`.
