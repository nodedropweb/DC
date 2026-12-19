# ADR-0064: Eigene Chat-Oberfläche (Element Web)

Status: akzeptiert · Datum: 2026-12-19

## Kontext
Das Matrix-Konto entsteht bei der Anmeldung über Drupal Center, es fehlte aber eine Oberfläche. Mitglieder hätten eine fremde App öffnen und den Server von Hand eintragen müssen.

## Entscheidung
- Element Web (`vectorim/element-web:v1.12.38`) läuft selbst, im Profil `matrix`, auf eigenem Hostnamen (`CHAT_HOST`), getrennt von Drupal und Synapse.
- Server fest voreingestellt, Anmeldung sofort über Drupal Center, ohne Rückfrage (`sso.client_whitelist`). Keine Registrierung, keine Gäste, keine Anrufe, Widgets, Identitäts- oder Integrationsdienste.
- Im Benutzerprofil führt „Chat öffnen“ dorthin.

## Offen
- Mitglieder können mit dieser Oberfläche auch untereinander schreiben und Räume anlegen. Moderation, Regeln und Datenschutzerklärung dafür entscheidet das Team.
- Die Benachrichtigungen des Bots sind nicht Ende-zu-Ende-verschlüsselt.
- Handy-Browser und -Apps sind nicht geprüft.
- Element regelmäßig aktualisieren, wie Synapse (ADR-0063).
