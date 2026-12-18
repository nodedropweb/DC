# Datenschutzdokumentation – Drupal Center (Relaunch)

Stand: 2026-12-18 · **Entwurf, technisch belegt, noch nicht juristisch geprüft.**

Diese Unterlagen beschreiben, welche personenbezogenen Daten das System tatsächlich verarbeitet. Grundlage sind der Code, die Konfiguration im Repository und die Läufe im Docker-Stack (ADR-0021, ADR-0022). Was nicht geprüft wurde, ist ausdrücklich als **offen** markiert. Platzhalter in `[eckigen Klammern]` muss der Verantwortliche ausfüllen.

| Dokument | Zweck | DSGVO |
|---|---|---|
| [verarbeitungsverzeichnis.md](verarbeitungsverzeichnis.md) | Verarbeitungstätigkeiten, Daten, Zwecke, Rechtsgrundlagen, Fristen | Art. 30 |
| [loeschkonzept.md](loeschkonzept.md) | Aufbewahrungsfristen und Löschwege je Datenart | Art. 5, 17 |
| [betroffenenrechte.md](betroffenenrechte.md) | Ablauf für Auskunft, Export, Berichtigung, Löschung | Art. 12–20 |
| [technische-und-organisatorische-massnahmen.md](technische-und-organisatorische-massnahmen.md) | Sicherheits- und Datenschutzmaßnahmen | Art. 25, 32 |
| [datenschutzerklaerung-entwurf.md](datenschutzerklaerung-entwurf.md) | Entwurf für die öffentliche Erklärung | Art. 13 |
| [dsfa-schwellwertanalyse.md](dsfa-schwellwertanalyse.md) | Ist eine Folgenabschätzung nötig? | Art. 35 |

## Was die Prüfung am Code geändert hat
- Kommentare speichern **keine IP-Adresse** mehr (Drupal-Standard wäre „ja“).
- nginx schreibt **keine Zugriffsprotokolle** mehr.
- Stimmen eines gelöschten Kontos werden **anonymisiert** (Summen bleiben).
- Es gibt einen **Datenexport pro Konto**: `drush dc:user-export <uid>`.
- Update-Modul und Sicherheits-Feed des Kerns (Anfragen an updates.drupal.org) sind aus.
- Matrix-Konto-Löschung per `scripts/matrix-delete-user.sh <UID>`; Danse-/Push-Queue-Daten werden nach 30/7 Tagen gelöscht; Synapse-Seiten laden keine Fremdserver mehr (ADR-0024).
- Registrierung mit Mailversand (ADR-0028) und Spam-Schutz mit Moderationsrolle (ADR-0029) sind dokumentiert: Honeypot speichert Client-IPs **fehlgeschlagener** Absendungen höchstens rund 10 Minuten; die Rolle „Moderation“ hat keinen Zugriff auf Nutzerverwaltung und E-Mail-Adressen.

Siehe ADR-0023 (Code-Korrekturen), ADR-0028 und ADR-0029.

## Offene Punkte (Kurzliste)
Hosting-/Mail-Anbieter und AV-Verträge, Aufbewahrung von Backups, Inaktivitätsfrist für Konten, Frist für nicht freigegebene Registrierungen, Produktions-SMTP, Impressum/Verantwortlicher. Details in den Dokumenten.
