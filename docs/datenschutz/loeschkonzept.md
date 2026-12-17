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
| Matrix-Opt-in, Raum-ID, Thread-Abos | bis Kontolöschung | `users_data` wird mit dem Konto gelöscht | umgesetzt (Kern) |
| Danse-Benachrichtigungen | bis Kontolöschung | beim Löschen/Zuordnen werden sie gelöscht (Danse-Hook `user_cancel`) | umgesetzt (Modulcode geprüft); bei „Sperren“ nur als zugestellt markiert |
| Push-Queue-Einträge (advancedqueue) | nach Verarbeitung | **offen**: prüfen, ob Reste mit UID/Entität bleiben, ggf. Aufräum-Job |
| Matrix-Nachrichten | 365 Tage (Synapse-Retention), nach Kontolöschung früher auf Anfrage | Synapse-Admin-API (Deaktivieren mit Erase) | **manuell, ungetestet** |
| Matrix-Konto | bis Löschung | `POST /_synapse/admin/v1/deactivate/<matrix-id>` mit `{"erase": true}` (nur intern, Caddy blockt `/_synapse/admin/*` von außen) | **manuell, ungetestet** |
| Synapse-IP-Daten | 28 Tage (`user_ips_max_age`) | automatisch | umgesetzt (Konfiguration) |
| Sitzungen | ≤ ca. 2,3 Tage nach letzter Aktivität (`gc_maxlifetime` 200000 s); Cookie max. ca. 23 Tage (`cookie_lifetime` 2000000 s, Drupal-Standard) | automatisch (Garbage Collection) | umgesetzt (Standardwerte) |
| Anmeldeversuchs-Zähler (IP/Konto) | 1 h / 6 h | automatisch (`flood`) | umgesetzt (Kernwerte) |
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
