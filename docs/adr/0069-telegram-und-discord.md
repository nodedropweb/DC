# ADR-0069: Telegram-Hinweise und Discord-Ankündigungen

Status: akzeptiert (Dev), mit echten Zugängen noch nicht getestet · Datum: 2026-12-20

## Kontext
WhatsApp verlangt für Nachrichten Geld. Gewünscht sind kostenlose Wege. Signal ist zurückgestellt (keine offizielle Bot-Schnittstelle). Das sind keine Brücken im Sinn von [ADR-0041](0041-anbindbare-messenger.md): Es werden keine Chats gespiegelt und keine Fremdkonten bei uns gespeichert.

## Entscheidung
Modul `dc_messenger`:
- **Telegram:** persönlicher Hinweis, Opt-in im Profil, Kanal im Push Framework. Die Nachricht enthält nur „Es gibt Neues“ und einen Link. Gespeichert wird die Chat-ID, sie verschwindet mit dem Konto. `/stop` oder das Profil trennen; blockiert jemand den Bot, wird die Verbindung gelöscht. Der Bot fragt selbst ab, von außen ist nichts erreichbar.
- **Discord:** Titel und Link neuer öffentlicher Neuigkeiten und Fragen in einen Kanal (Webhook), ohne Namen, ohne Erwähnungen. Keine persönlichen Nachrichten.
- **Aus als Standard:** Ohne Token bzw. Webhook-Adresse in `secrets/` passiert nichts. Die Werte stehen nie in Konfiguration, Repo oder Protokoll.

## Vor dem Einschalten
- `./scripts/init-secrets.sh` ausführen (auch bei bestehenden Installationen, sonst startet Compose nicht).
- Datenschutzerklärung: Platzhalter zu Anbietern und Drittländern füllen, Verarbeitungsverzeichnis ergänzen.

## Folgen
- Telegram und Discord erfahren, wann ein Mitglied einen Hinweis bekommt bzw. welche Titel veröffentlicht werden.
- Ein in Drupal gelöschter Beitrag bleibt in Discord stehen und muss dort von Hand entfernt werden.
- Zustellung läuft über Cron.
