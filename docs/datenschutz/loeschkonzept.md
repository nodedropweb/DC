# Löschkonzept

Grundsatz: so wenig speichern wie möglich, so kurz wie möglich. „Umgesetzt“ heißt: im Code/Konfiguration vorhanden und getestet; „manuell“ heißt: Betreiber-Handlung nötig; „offen“: noch nicht entschieden/geprüft.

## Fristen und Löschwege
| Datenart | Frist | Löschweg | Stand |
|---|---|---|---|
| Konto (Name, E-Mail, Hash, Zeiten) | bis Löschung durch Person/Betreiber | Konto löschen (Methode siehe unten) | umgesetzt (Drupal-Kern) |
| Inaktive Konten | `[z. B. 36 Monate ohne Login]`, vorher Hinweis-Mail | manuell per Drush | **offen** (Frist festlegen) |
| Beiträge (Fragen/Antworten) | bis Kontolöschung | Standard: dem Konto „Anonym“ zuordnen; auf Wunsch vollständig löschen | umgesetzt (Kern); Autorname wird auf „Anonym“ gesetzt |
| Abgegebene Stimmen | bis Kontolöschung | **anonymisiert** (Konto 0), Summen bleiben | umgesetzt + Kernel-Test |
| Profilfelder | bis Änderung/Kontolöschung | mit dem Konto | umgesetzt |
| Reputation, Badges | nicht gespeichert, laufend berechnet | entfällt mit den Beiträgen/Stimmen | umgesetzt |
| Matrix-Opt-in, Raum-ID, Thread-Abos | bis Kontolöschung | `users_data` wird mit dem Konto gelöscht | umgesetzt (Kern); Matrix-Seite siehe unten |
| Danse-Ereignisse und -Benachrichtigungen | **30 Tage** (Standard wäre „für immer“); bei Kontolöschung sofort | Danse-Prune per Cron (`danse.settings: prune.content`), beim Löschen/Zuordnen zusätzlich Danse-Hook `user_cancel` | umgesetzt + im Stack geprüft (gealterter Datensatz wurde gelöscht); bei „Sperren“ nur als zugestellt markiert |
| Push-Queue-Jobs (advancedqueue, enthalten Nutzer-ID und Benachrichtigungs-ID) | **7 Tage** nach Verarbeitung (Standard wäre „für immer“) | Queue-Schwellwert, Aufräumen beim Cron | umgesetzt + im Stack geprüft (gealterter Job wurde gelöscht) |
| Matrix-Nachrichten | 365 Tage (Synapse-Retention); bei Kontolöschung sofort | `scripts/matrix-delete-user.sh <UID>` entfernt den Benachrichtigungsraum samt allen Nachrichten | umgesetzt + im Stack geprüft (Räume und Ereignisse danach 0) |
| Matrix-Konto | bis Löschung | dasselbe Skript: Verknüpfung Drupal-UID↔Matrix-ID entfernen, Konto deaktivieren und löschen („erase“: Anzeigename leer, Tokens weg). Läuft über einen kurzlebigen Admin im Container; die Admin-API bleibt von außen gesperrt | umgesetzt + im Stack geprüft. **Reihenfolge:** zuerst Matrix-Skript, dann Drupal-Konto löschen (die Raum-ID steht in den Nutzerdaten des Kontos) |
| Matrix-Reste nach Löschung | Zeile des deaktivierten Kontos (nur pseudonyme ID `@u<UID>`, ohne Namen) bleibt in Synapse; IP-Zeilen 28 Tage | – | akzeptiert: ohne Verknüpfung nicht auf eine Person zurückführbar |
| OAuth-Autorisierungscode/Access-Token | 5 Minuten; abgelaufene werden per Cron gelöscht | automatisch | umgesetzt + geprüft (Token-Tabelle nach Cron leer); Refresh-Token nicht aktiv (nur Grant `authorization_code`) |
| Synapse-IP-Daten | 28 Tage (`user_ips_max_age`) | automatisch | umgesetzt (Konfiguration) |
| Sitzungen | ≤ ca. 2,3 Tage nach letzter Aktivität (`gc_maxlifetime` 200000 s); Cookie max. ca. 23 Tage (`cookie_lifetime` 2000000 s, Drupal-Standard) | automatisch (Garbage Collection) | umgesetzt (Standardwerte) |
| Anmeldeversuchs-Zähler (IP/Konto) | 1 h / 6 h | automatisch (`flood`) | umgesetzt (Kernwerte) |
| Spam-Schutz-Einträge (Honeypot, Tabelle `honeypot_user`: IP, Nutzer-ID, Zeit fehlgeschlagener Absendungen) | **300 s** (`honeypot.settings: expire`), Löschung beim nächsten Cron (alle 5 Minuten), also spätestens nach rund 10 Minuten | automatisch (Cron, Modul-Hook) | umgesetzt (Konfiguration; Löschung im Modulcode belegt, im Stack nicht gesondert geprüft). Blockierte Versuche stehen nicht im Ereignisprotokoll (`log: false`, ADR-0029) |
| Suchindex (`search_api_db`-Tabellen: Wörter aus Titel, Beitrag, Antworten; Autor-ID) | folgt dem Beitrag; Beitrag gelöscht oder zurückgezogen → Eintrag entfällt | automatisch (Search API, Cron) | umgesetzt; Löschung eines Beitrags im Stack nicht gesondert geprüft. Suchbegriffe werden nicht gespeichert (kein Suchprotokoll) |
| Registrierungsanfragen ohne Freigabe (Name, E-Mail) | `[z. B. 14 Tage]`, danach Konto löschen | manuell per Drush | **offen** (Frist festlegen; Standard ist Freigabe durch Admin, ADR-0028) |
| Bestätigungs- und Passwort-Mails | Einmal-Links laufen ab (Drupal-Kern, Standard 24 h; Wert nicht gesondert geprüft); Aufbewahrung der Mails beim Mail-Dienstleister `[Frist]` | Mailserver | **offen** (Produktions-SMTP); im Dev-Stack hält Mailpit Mails nur im Arbeitsspeicher |
| Ereignisprotokoll (dblog) | letzte 1.000 Einträge | automatisch (Cron) | umgesetzt (Standardwert); enthält u. a. IP |
| Kommentar-IP | wird nicht gespeichert | – | umgesetzt + Kernel-Test |
| Zugriffslogs nginx/Caddy | werden nicht geschrieben | – | umgesetzt (Konfiguration) |
| Backups | `[z. B. 30 Tage]` | Rotation | **offen** (Schritt 5): enthalten bis zum Ablauf auch gelöschte Daten; Wiederherstellung muss Löschungen erneut anwenden |
| Server-/Hoster-Logs | `[Anbieter]` | – | **offen** |

## Kontolöschung – welche Methode?
Drupal bietet vier Methoden:
- **Konto sperren, Inhalte behalten** – kein Löschen, nur für Missbrauchsfälle.
- **Konto sperren, Inhalte unveröffentlichen** – wie oben, Beiträge verschwinden.
- **Konto löschen, Inhalte dem Konto „Anonym“ zuordnen** (`user_cancel_reassign`) – **Standardempfehlung**: Frage-und-Antwort-Threads bleiben lesbar, der Personenbezug entfällt (Autorname → „Anonym“, Stimmen → Konto 0, Benachrichtigungen gelöscht).
- **Konto und Inhalte löschen** (`user_cancel_delete`) – auf ausdrücklichen Wunsch (Art. 17); löscht auch Antworten anderer Nutzer nicht, aber akzeptierte Antworten dieses Kontos verschwinden und Threads können unvollständig werden.

Freitext in Beiträgen kann selbst Personenbezug enthalten (z. B. Namen im Text). Bei Löschwunsch: Beiträge prüfen und ggf. manuell redigieren.

## Ablauf
Siehe [betroffenenrechte.md](betroffenenrechte.md).
