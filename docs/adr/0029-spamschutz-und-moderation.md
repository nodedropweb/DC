# ADR-0029: Spam-Schutz (Honeypot) und Rolle „Moderation“

Status: akzeptiert (Dev), Teile offen · Datum: 2026-12-18

## Kontext
Die Registrierung ist mit ADR-0028 möglich, und die Lückenliste ([docs/abgleich-drupalcenter-de.md](../abgleich-drupalcenter-de.md), Punkt 5) nennt Spam-Schutz und Moderation als Voraussetzung für eine offene Registrierung. Privacy by Design ist verbindlich: Captcha-Dienste von Drittanbietern (reCAPTCHA, hCaptcha, Friendly Captcha) scheiden aus, weil sie Besucherdaten an Fremdserver senden.

## Entscheidung
- **Modul `drupal/honeypot`** (2.2, Security-Team-Schutz, ≈ 147.000 Sites; geprüft mit `scripts/check-module.sh`): verstecktes Feld plus Mindestzeit je Formular, ohne Fremdserver, ohne Cookies. Aktiv für alle Formulare (`protect_all_forms`), zusätzlich ausdrücklich Registrierung und Passwort-Reset. Mindestzeit 5 Sekunden; der Login bleibt wie im Modul voreingestellt ausgenommen.
- **Keine Protokollierung** blockierter Versuche (`log: false`), damit keine IP-Adressen im Log landen (ADR-0023).
- **Rolle `moderator` („Moderation“):** `access content overview`, `administer comments`, `edit any question content`, `delete any question content`, `view own unpublished content`, `view the administration theme`. Bewusst **ohne** `administer users` (keine Rechtevergabe), ohne E-Mail-Adressen der Nutzer, ohne Konfigurations- und Modulzugriff.
- **Einrichtung:** `scripts/setup-spamschutz.sh` (idempotent).

## Geprüft (Dev-Stack)
- Registrierungsformular: normaler Besucher (7 s Wartezeit) wird durchgelassen, sofort abgeschickte Formulare und Formulare mit ausgefülltem Honeypot-Feld werden blockiert („Bitte … Sekunden warten“).
- Moderator: `/admin/content` und `/admin/content/comment` erreichbar, `/admin/people`, `/admin/config`, `/admin/modules`, `/admin/people/roles` mit 403.

## Befunde und Datenschutz
- **Honeypot speichert IP-Adressen:** Für fehlgeschlagene Versuche schreibt das Modul Client-IP (`hostname`), Nutzer-ID und Zeit in die Tabelle `honeypot_user`; der Cron löscht Einträge nach `expire` (300 s). Die Wartezeit wächst je IP exponentiell (`time_limit + e^n − 1`, höchstens `expire`). Das ist eine kurzlebige Sicherheitsmaßnahme (berechtigtes Interesse) und muss im Verarbeitungsverzeichnis, in der Datenschutzerklärung und im Löschkonzept stehen: **noch nicht ergänzt.**
- **Client-IP hinter dem Proxy:** Die Zählung je Besucher setzt voraus, dass Drupal die echte Client-IP über `X-Forwarded-For` bekommt. `settings.php` setzt `reverse_proxy`, die vertrauenswürdigen Proxy-Adressen kommen aus `REVERSE_PROXY_ADDRESSES`; in Produktion muss das gesetzt sein, sonst teilen sich alle Besucher die IP des Proxys und blockierte Bots verlängern die Wartezeit für alle.

## Offen
- **Meldefunktion** („Beitrag melden“) und Warteschlange für Moderatoren: nicht gebaut (eigenes Modul oder `flag`).
- **Konten sperren:** Drupal kennt dafür keine feinere Berechtigung als `administer users`; Moderatoren können Konten daher nicht sperren. Lösung offen (kleines Modul mit eigener Berechtigung).
- **Beiträge zurückhalten:** Neue Nutzer ohne Freigabe posten sofort; eine Vorab-Moderation für Erstbeiträge ist nicht eingerichtet. Moderatoren können Kommentare freigeben und Fragen löschen, Fragen aber nicht per Statusfeld zurückziehen (dafür bräuchte es `administer nodes`).
- **Rate-Limits** für Beiträge und Registrierungen je IP.
- Bots, die das Honeypot-Feld erkennen und die Wartezeit einhalten, werden nicht gestoppt; bei Bedarf ist eine zweite Stufe (selbst gehostetes Captcha wie ALTCHA, Proof-of-Work) zu prüfen.
