# Technische und organisatorische Maßnahmen (Art. 25, 32 DSGVO)

Nur Maßnahmen, die im Repository belegt sind. Quelle in Klammern.

## Datenschutz durch Technikgestaltung (Art. 25)
- Opt-in für Matrix-Benachrichtigungen, **standardmäßig aus** (ADR-0012, `dc_pf_matrix`).
- Datensparsame Nachrichten: nur Fragetitel und Link, kein Antworttext, kein Autor (ADR-0013).
- Reputation und Badges werden **berechnet, nicht gespeichert** (ADR-0014/0017).
- Stimmen ohne IP-Hash (`vote_source` konstant), Kommentare ohne IP-Adresse, keine Aufrufzähler.
- SSO ohne E-Mail-Scope, Matrix-ID pseudonym `@u<UID>` (ADR-0010).
- Keine externen Ressourcen: Schriften selbst gehostet, keine CDNs, keine Analyse, keine Gravatar-Anfragen (ADR-0018). Anzeigemodus nur im Browser-Speicher.
- Matrix-Föderation dauerhaft aus, `report_stats: false`, Presence aus, keine Fremd-Schlüsselserver (ADR-0006/0008).
- Synapse-Seitenvorlage ohne externe Logos, `Referrer-Policy: no-referrer` für den Matrix-Host; Aufbewahrungsfristen für Danse (30 Tage) und Push-Queue (7 Tage) (ADR-0024).
- Update-Modul und Sicherheits-Feed des Kerns aus (kein Seitenabgleich mit drupal.org; ADR-0021).
- Volltextsuche ohne externen Dienst (Search API, Datenbank-Backend), Suchbegriffe nirgends gespeichert, zurückgehaltene Antworten nicht indiziert, Zugriffsprüfung im Index (ADR-0030).
- Spam-Schutz ohne Fremddienst (Honeypot statt Captcha-Dienst); blockierte Versuche nicht protokolliert, IP nur kurzzeitig in `honeypot_user` (ADR-0029).

## Zugriffskontrolle
- Rollen/Rechte minimal: Anonyme lesen nur; Angemeldete fragen, antworten, voten; FAQ nur Rolle `faq_editor` (ADR-0016). Selbstbewertung und Bewertung durch Anonyme technisch verhindert (Kernel-Tests).
- Vote- und Akzeptieren-Aktionen nur per POST mit CSRF-Token.
- Eingaben: eingeschränkte Textformate (`forum_html`, `faq_html`); externe Links `nofollow ugc noopener`.
- Admin-Oberfläche in eigenem Theme; Synapse-Admin-API von außen gesperrt (Caddy: `/_synapse/admin/*` → 403).
- Rolle `moderator` ohne `administer users`, ohne E-Mail-Adressen, ohne Konfigurations- und Modulzugriff; im Dev-Stack geprüft (403 auf `/admin/people`, `/admin/config`, `/admin/modules`; ADR-0029).
- Registrierung standardmäßig mit Freigabe durch die Administration und E-Mail-Bestätigung (ADR-0028).

## Transport, Netz, Geheimnisse
- TLS über Caddy mit HSTS, `nosniff`, `Referrer-Policy: strict-origin-when-cross-origin` (ADR-0007).
- Netzsegmentierung: Datenbanken, Redis und Matrix-Brücke in `internal`-Netzen ohne Internetzugang (ADR-0003).
- Secrets als Docker-Secrets/Dateien, nicht in Umgebungsvariablen oder Images (ADR-0005); Redis nur mit Passwort.
- Container: `cap_drop: ALL`, `no-new-privileges`, Speicherlimits.
- Mailversand im Dev-Stack über Mailpit im internen Netz `mail` (kein Internetzugang, Weboberfläche nur auf `127.0.0.1`; ADR-0028).

## Protokollierung
Siehe Verarbeitungsverzeichnis V6: nginx-/Caddy-Zugriffslog aus, Synapse ab WARNING, Drupal-Ereignisprotokoll begrenzt auf 1.000 Einträge.

## Integrität und Tests
- 79 Unit-/Kernel-Tests (ADR-0013), Browser-Durchläufe im Docker-Stack (ADR-0021/0022), Abhängigkeitsprüfung mit `composer audit` statt Update-Feed.

## Noch nicht umgesetzt (offen)
- Verschlüsselung/Rotation der Backups, Wiederherstellungstest (Schritt 5).
- Festplattenverschlüsselung des Hosts `[Hoster]`.
- Rate-Limits am Proxy über den Drupal-Flood-Schutz hinaus.
- Produktions-SMTP: Zugangsdaten als Secret, SPF/DKIM/DMARC der Absenderdomain (ADR-0028); `REVERSE_PROXY_ADDRESSES` setzen (ADR-0029).
- Redis-Cache-Pfad im Stack ungetestet (phpredis in der Sandbox nicht installierbar).
- Barrierefreiheitstest, Penetrationstest, Härtung Produktion.
- Schulung/Verpflichtung der Betreiber, Zuständigkeiten, Pannenprozess.
