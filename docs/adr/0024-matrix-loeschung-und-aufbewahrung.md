# ADR-0024: Matrix-Kontolöschung, Aufbewahrungsfristen, Token-Laufzeiten

Status: akzeptiert · Datum: 2026-12-17

## Kontext
Drei Punkte aus der Datenschutzdokumentation (ADR-0023) waren ungeprüft: Löschung des Matrix-Kontos, Reste in der Push-Queue, Token-Laufzeiten.

## Befunde und Entscheidungen
1. **Matrix-Löschung:** `scripts/matrix-delete-user.sh <UID>` registriert einen kurzlebigen Admin per Shared Secret **im Synapse-Container** (die Admin-API bleibt von außen gesperrt), entfernt den Benachrichtigungsraum samt Nachrichten (`DELETE /_synapse/admin/v2/rooms`, purge), hebt die OIDC-Verknüpfung auf, deaktiviert und löscht das Konto (`erase`) und entfernt den Admin wieder. Im Stack geprüft: danach 0 Räume/Ereignisse, Konto deaktiviert/erased, Anzeigename leer, keine Tokens. Eine bloße Kontodeaktivierung hätte **nicht** gereicht: Die Nachrichten stammen vom Bot, nicht vom Nutzer, und blieben bis zur Retention stehen. Reste: Zeile des deaktivierten Kontos (pseudonyme ID) und IP-Zeilen bis 28 Tage. Reihenfolge: erst Matrix, dann Drupal (Raum-ID liegt in den Nutzerdaten).
2. **Push-Queue und Danse behielten alles unbegrenzt** (erledigte Jobs mit Nutzer-ID, Ereignisse und Benachrichtigungen mit Nutzer-ID). `dc_pf_matrix` setzt jetzt per Install-/Update-Hook: Danse 30 Tage, Queue 7 Tage. Im Stack mit künstlich gealterten Datensätzen bestätigt; Kernel-Test.
3. **Token-Laufzeiten:** Der Client `synapse` erlaubt nur den Grant `authorization_code`; Autorisierungscode und Access-Token laufen nach 300 s ab (`setup-oidc.sh` setzt es jetzt ausdrücklich), Refresh-Token nicht aktiv. Abgelaufene Tokens löscht der Cron („Deleted 2 expired tokens“, Tabelle danach leer).
4. **Fremdserver im Browser:** Die Standardvorlage von Synapse (SSO-Bestätigungsseite) lud ein Logo von `matrix.org` → der Browser der Nutzer kontaktierte einen Fremdserver. Im Browser-Test sichtbar, serverseitig nicht. Jetzt eigene `_base.html` ohne Logos (`render-config.sh`, `custom_template_directory`) und `Referrer-Policy: no-referrer` am Matrix-Host. Nachtest: nur noch eigene Hosts.

## Offen
Backups (Löschung wirkt erst nach Fristablauf), Matrix-Export für Auskunft nicht als Skript, Hoster/Mail-Anbieter, Inaktivitätsfrist.
