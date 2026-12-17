# ADR-0012: Matrix-Benachrichtigungen über Danse, Push Framework und eigenen Kanal
**Status:** akzeptiert · **Datum:** 2026-12-17
**Kontext:** Erstes Ereignis laut Auftraggeber: „Neue Antworten“. Zustellung als private Matrix-Nachricht, Opt-in standardmäßig aus (Entscheidungen 1 und 2).
**Entscheidung:**
- **Ereignisse und Abos:** `drupal/danse` (2.3.8, Drupal ≥ 11.3) mit Untermodul `danse_content`: Ein neuer Kommentar erzeugt ein Ereignis; Nutzer abonnieren eine Frage (Thema `comment`).
- **Zustellung:** `drupal/push_framework` (Warteschlange, Kanäle). Eigener Kanal `dc_matrix` im Modul `dc_pf_matrix`.
- **Bot ohne Passwort:** Synapse-Application-Service `dcbot` (`docker/synapse/appservice-dcbot.yaml.tpl`, Tokens als Docker-Secrets `synapse_as_token`/`synapse_hs_token`, Registrierung nur im Container-FS). Drupal handelt mit dem `as_token` als `@dcbot`, legt pro Nutzer einen privaten Direktraum an (`trusted_private_chat`) und sendet idempotent (Transaktions-ID).
- **Empfänger:** `@u<UID>:<server_name>` – dieselbe pseudonyme ID wie beim SSO (ADR-0010); der Nutzer braucht einmal einen SSO-Login.
- **Opt-in:** Checkbox im eigenen Profil, Standard aus (`user.data`); gespeichert werden nur Flag und Raum-ID, beides verschwindet mit dem Konto. Logs enthalten keine Nachrichteninhalte.
- **Nicht verwendet:** `drupal/matrix_api` (legt Token in der Konfiguration ab, widerspricht ADR-0005; nur dünner HTTP-Wrapper).
- Rechte: Dienst `init-perms` setzt einmalig Schreibrechte auf den Drupal-Volumes (php läuft ohne `CAP_CHOWN`).
**Im Test bestätigt (Dev-Stack):** Kommentar von „bob“ → Danse-Ereignis → Benachrichtigung → Push-Queue → Direktraum mit Nachricht von `@dcbot`; zweite Antwort kam ebenfalls an.
**Nachtrag (Tests, ADR-0013):** Text jetzt datensparsam: „Neue Antwort auf „<Frage>“: <URL>“ (ohne Kommentartext/Autor; feste öffentliche Basis-URL `dc_public_base_url`, da Cron/CLI keinen Host kennt). Die Zustellung läuft über den Dienst `cron` (alle 5 Minuten `drush cron`); im Test wurde Cron manuell angestoßen, der Takt des Dienstes selbst wurde nicht abgewartet. Kein Matrix-Konto: Kanal wiederholt bis 5×, danach Abbruch (per Kernel-Test belegt).
**Offen:** Update-Modul/Update-Abfragen an drupal.org sind im Minimalprofil aktiv und senden Seitendaten (Privacy-Prüfung für Produktion); Ende-zu-Ende des Cron-Dienst-Takts.
