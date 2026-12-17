# Betroffenenrechte – Abläufe

Fristen: Antwort ohne unangemessene Verzögerung, spätestens **1 Monat** (Art. 12 Abs. 3). Identität prüfen: Anfrage nur über die im Konto hinterlegte E-Mail-Adresse oder nach Anmeldung. Anfragen an `[Kontaktadresse]`.

## Auskunft und Datenübertragbarkeit (Art. 15, 20)
```bash
docker compose exec -T php vendor/bin/drush dc:user-export <UID> > auskunft-<UID>.json
```
Der Export enthält: Konto (Name, E-Mail, Zeiten, Rollen, Sprache), freiwillige Profilfelder, eigene Beiträge und Antworten (mit Text), abgegebene Stimmen, Reputation, sowie gespeicherte Einstellungen und Abos (`users_data`). Maschinenlesbar (JSON). Test: Kernel-Test `testExportContainsAllPersonalDataOfAnAccount`.
**Nicht enthalten:** Matrix-Nachrichten (liegen in Synapse; auf Anfrage über die Synapse-Admin-API exportierbar, nicht als Skript umgesetzt), Sicherungskopien, Sitzungs-/Flood-/Ereignisprotokoll-Zeilen mit IP (kurzlebig, nur mit Konto-Zuordnung auffindbar über `drush watchdog:show`).

## Berichtigung (Art. 16)
Nutzer ändern Name (nur über Betreiber), E-Mail, Profilfelder selbst unter „Konto bearbeiten“.

## Löschung (Art. 17)
1. Anfrage bestätigen, Frist notieren.
2. Wunsch klären: Inhalte anonymisieren (Standard) oder löschen.
3. Matrix **vor** dem Drupal-Konto löschen (sonst fehlt die Raum-ID): `./scripts/matrix-delete-user.sh <UID>` – entfernt den Benachrichtigungsraum samt Nachrichten, hebt die Verknüpfung auf und löscht das Matrix-Konto. Im Stack geprüft (ADR-0024). Danach Schritt 4.
4. Drupal-Konto löschen:
   - **Inhalte anonymisieren (Standard):** `drush user:cancel <name> --reassign-content` (Konto wird gelöscht, Beiträge gehören „Anonym“). Alternativ über die Oberfläche: `/user/<UID>/cancel`.
   - **Inhalte löschen:** `drush user:cancel <name> --delete-content`.
   - Achtung: `drush user:cancel <name>` ohne Option **sperrt** das Konto nur, es löscht nicht.
5. Backups: Löschung gilt nach Ablauf der Backup-Frist; Rückspielen nur mit erneuter Löschung (**Prozess offen**).
6. Bestätigung an die Person.

## Einschränkung, Widerspruch (Art. 18, 21)
- Matrix-Benachrichtigung: Haken im Profil entfernen (wirkt sofort für künftige Nachrichten).
- Sonstige Verarbeitung auf lit. f (Sicherheit): Prüfung im Einzelfall.

## Widerruf der Einwilligung (Art. 7 Abs. 3)
Matrix-Opt-in und freiwillige Profilfelder jederzeit im Profil abschaltbar/entfernbar.

## Pannen (Art. 33/34)
Meldung binnen 72 h an die Aufsichtsbehörde, wenn ein Risiko besteht. Kontakt und Zuständigkeit: `[Behörde, interner Ansprechpartner]`. Ablauf beim Betreiber festlegen (**offen**).
