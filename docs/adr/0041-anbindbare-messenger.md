# ADR-0041: Anbindbare Messenger (Matrix-Brücken)

Status: vorgeschlagen (Entscheidung durch das Team offen) · Datum: 2026-12-19

## Kontext
Der Matrix-Server (ADR-0004, ADR-0012) dient bisher nur den Benachrichtigungen. Gefragt ist, welche anderen Messenger sich über Matrix-Brücken („Bridges“) anbinden ließen. Privacy by Design ist verbindlich, und ADR-0022 setzt auf Ende-zu-Ende-Verschlüsselung.

Grundlage ist die Brückenübersicht auf matrix.org und die Dokumentation von mautrix (docs.mau.fi), gelesen am 19.12.2026. Die Seiten nennen Status, Lizenz und benötigten Zugang, aber **keine** Hinweise zu Datenschutz, Nutzungsbedingungen oder Kontosperrung. Diese Bewertung ist daher eine eigene Einordnung und kein Befund der Projekte. Brückenspezifische Sicherheitsseiten und die letzte Aktivität der Projekte wurden nicht geprüft.

## Was eine Brücke technisch bedeutet
- Eine Brücke übersetzt zwischen Matrix und dem Fremdnetz und muss die Inhalte dafür verarbeiten. Sie ist damit ein Punkt, an dem Ende-zu-Ende-Verschlüsselung endet (eigene Einordnung, auf den Projektseiten nicht ausdrücklich erwähnt).
- **Puppeting** (mautrix-Brücken sind überwiegend so gebaut): Die Nutzerin meldet ihr eigenes Konto beim Fremdnetz an, und die Brücke hält deren Zugang. **Relay:** ein Bot-Konto der Betreiber verbindet gemeinsame Räume.
- Ein Brückenbetrieb braucht Admin-Rechte am Homeserver (Application Service) und meist eine eigene PostgreSQL-Datenbank.

## Überblick der Brücken (Stand 19.12.2026)
| Netz | Brücke | Status laut matrix.org | Lizenz | Hinweis |
|---|---|---|---|---|
| IRC | matrix-appservice-irc; Heisenbridge | stabil | Apache-2.0; MIT | offenes Protokoll, kein E2E |
| XMPP | matrix-bifrost; parsee | Beta; Alpha | Apache-2.0; AGPL | offenes Protokoll |
| E-Mail | Postmoogle | stabil | GPL-3.0 | ein Raum = ein Postfach, eigener SMTP-Server |
| Slack | mautrix-slack | stabil | AGPL-3.0 | Puppeting; ältere Brücken veraltet |
| Discord | mautrix-discord; matrix-appservice-discord; Out Of Your Element | Beta; Beta; stabil | AGPL; Apache; AGPL | Zugang als Nutzer oder Servereigner |
| Telegram | mautrix-telegram | Beta | AGPL-3.0 | Puppeting und Relay |
| Signal | mautrix-signal | stabil | AGPL-3.0 | Puppeting über „verknüpfte Geräte“ |
| WhatsApp | mautrix-whatsapp | stabil | AGPL-3.0 | Puppeting, Telefon nötig; ob die Schnittstelle offiziell ist, steht auf den Seiten nicht |
| Facebook Messenger, Instagram | mautrix-meta | stabil | AGPL-3.0 | Messenger-Seite nennt E2E „across the bridge“, Bedeutung unklar |
| SMS/RCS | mautrix-gmessages | stabil | AGPL-3.0 | Puppeting über Google Messages |
| X, LinkedIn | mautrix-twitter; mautrix-linkedin | stabil | AGPL-3.0 | Puppeting für Direktnachrichten |

Nicht geprüft: Bluesky, Google Chat, Google Voice, Zulip. Veraltet laut matrix.org und nicht in Betracht: mautrix-facebook, mautrix-instagram, matrix-appservice-slack, matrix-puppet-slack, mx-puppet-slack, android-sms.

## Entscheidungsvorschlag
**1. Grundsatz.** Drupal Center schaltet **keine Brücke im Standardbetrieb**. Die Benachrichtigungen (ADR-0012) bleiben ein privater Matrix-Direktraum ohne Brücke. Brücken sind ein eigener, später beschlossener Ausbau.

**2. Voraussetzungen für jede Brücke** (sonst nicht ohne neuen ADR):
- Eigener Betrieb auf unserer Infrastruktur, **kein gehosteter Dritt­dienst** (zum Beispiel Beeper), damit keine Inhalte außer Haus gehen.
- **Kein Puppeting.** Es würde Zugangsdaten oder Sitzungen von Nutzerinnen für Fremdnetze bei uns speichern, ein Verstoß gegen Privacy by Design.
- **Nur öffentliche Gemeinschaftsräume** im Relay-Modus, nie Direktnachrichten und nie die privaten Benachrichtigungsräume.
- Hinweis auf die Brücke im Raum, Eintrag in der Datenschutzerklärung (Drittanbieter, Datenfluss) und Löschweg in `scripts/matrix-delete-user.sh` (ADR-0024).
- Eigenes Datenbank-Netz, keine Einträge in den Nutzerdaten von Drupal.

**3. Einstufung.**
- **Vertretbar (offene Protokolle):** IRC und XMPP als Relay in öffentlichen Räumen, E-Mail über Postmoogle für Support-Postfächer nur mit eigener Domain.
- **Nur mit Einzelfallentscheidung (kommerzielle Dienste, die die Community bereits nutzt):** Slack (Drupal-Gemeinschaft), Discord, Telegram, jeweils nur als Relay in öffentlichen Räumen.
- **Nicht vorgesehen:** WhatsApp, Facebook Messenger, Instagram, X, LinkedIn, SMS/RCS und Signal. Sie leben von Puppeting und privaten Chats, die Konzerne erhalten Metadaten, und die Projekte nennen keine Absicherung gegen Kontosperren oder Nutzungsbedingungen.

## Zu entscheiden
- Welche Gemeinschaftsräume sollen überhaupt mit anderen Netzen verbunden werden, und wer betreut sie?
- Ob Slack (Drupal) als erster Kandidat geprüft wird.
- Wer die Datenschutzerklärung dafür pflegt.

## Folgen
- Es ändert sich vorerst nichts am Stack; es wird keine Brücke installiert und nichts getestet.
- Wird eine Brücke gewünscht, folgen: Test im Dev-Stack mit Testkonto, Datenschutzprüfung nach ADR-0023, eigener ADR mit Ergebnis.
