# ADR-0028: Registrierung, Passwort-Reset und Mailversand

Status: akzeptiert (Dev), Produktion offen · Datum: 2026-12-18

## Kontext
Der Abgleich mit dem Bestand ([docs/abgleich-drupalcenter-de.md](../abgleich-drupalcenter-de.md), Punkt 1) zeigte: Die Registrierung stand auf `admin_only`, und der Mailversand lief über `php_mail`, was im Container nicht funktioniert. Ohne Mail gibt es weder Registrierung mit Bestätigung noch Passwort-Reset. Der Altbestand bringt keine Konten mit (ADR-0027), alle Nutzer müssen sich neu registrieren.

## Entscheidung
- **Modul `drupal/smtp`** (1.6, Security-Team-Schutz, ≈ 117.000 Sites; geprüft mit `scripts/check-module.sh`) ersetzt `php_mail`. Es bringt PHPMailer mit und wird über `smtp.settings` und `system.mail` konfiguriert.
- **Entwicklung:** `compose.dev.yaml` startet **Mailpit** (`axllent/mailpit:v1.27.0`). Es fängt alle Mails lokal ab, speichert sie nur im Arbeitsspeicher und veröffentlicht die Weboberfläche nur auf `127.0.0.1:8025`. Das Netz `mail` ist `internal` (kein Internetzugang); `php` hängt zusätzlich daran. `cap_drop: ALL`, `no-new-privileges`, Nutzer `65534`.
- **Einrichtung:** `scripts/setup-mail.sh` (idempotent) aktiviert `smtp`, setzt Transport, Absender (`noreply@<DRUPAL_HOST>`), `system.mail` und die Registrierung. Alle Werte sind per Umgebungsvariable überschreibbar (`SMTP_HOST`, `SMTP_PORT`, `SMTP_PROTOCOL`, `SMTP_AUTOTLS`, `MAIL_FROM`, `REGISTER_MODE`).
- **Registrierung:** Standard ist `visitors_admin_approval` (Freigabe durch einen Admin), E-Mail-Adresse wird per Link bestätigt (`verify_mail`). Passwörter setzen die Nutzer selbst über den Link; der Passwort-Reset nutzt dieselbe Mailstrecke.
- **`visitors` (offene Registrierung)** wird erst eingestellt, wenn ein Spam-Schutz vorhanden ist (Lückenliste, Punkt 5).

## Geprüft (Dev-Stack, Mailpit)
Registrierung über das Formular → Mail „Account details…“ von `noreply@drupal.localhost` mit Link zum Passwort setzen → Link wird angenommen → „Passwort vergessen“ → zweite Mail. Testnutzer und Mails danach gelöscht.

## Nicht geprüft / offen
- **Produktions-SMTP:** Hoster/Relay und Auftragsverarbeitungsvertrag (AVV) sind offen (stehen schon in der README). Zugangsdaten (Benutzer, Passwort) dürfen nicht in `smtp.settings` stehen, sondern als Secret-Datei und Override in `settings.php`; das ist noch nicht gebaut. Zugestellt wird in Produktion über das Netz `egress`; SPF, DKIM und DMARC der Absenderdomain sind einzurichten.
- **Deutsche Mailtexte:** Betreff und Text der Systemmails (Kontodetails, Passwort-Reset) sind noch englisch, die Übersetzungen in `dc_de` fehlen.
- **Spam-Schutz** (Honeypot/Captcha, Rate-Limits) und Moderation: eigener Punkt der Lückenliste.
- **Datenschutz:** Verarbeitungsverzeichnis, Löschkonzept und Datenschutzerklärung sind um E-Mail-Adresse, Bestätigungsmail und Mailversand zu ergänzen (Auftragsverarbeiter für den Versand).
- Ein Test mit einem echten Mailserver steht aus; geprüft wurde nur gegen Mailpit.
