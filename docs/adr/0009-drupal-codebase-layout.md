# ADR-0009: Drupal-Codebase-Layout und Settings aus Secrets
**Status:** akzeptiert · **Datum:** 2026-12-17
**Kontext:** Drupal 11 vanilla (ADR-0008) muss reproduzierbar in Compose laufen, ohne Secrets im Code.
**Entscheidung:**
- Composer-Root ist `drupal/` (`drupal/recommended-project` ^11, plus `drush/drush`, `drupal/redis`). Versioniert werden `composer.json/.lock`, `config/sync` und eigener Code; `vendor/`, `web/core` und `contrib` nicht.
- Entwicklung: `./drupal` wird als `/opt/drupal` in `php` gemountet (nginx bekommt `web/` read-only); Produktion: Codebase ins Image backen (offen für Schritt 5).
- `settings.php` ist secret-frei und im Repo: DB-Zugang, Hash-Salt und Redis-Passwort kommen aus `/run/secrets`, Hosts aus Umgebungsvariablen. `trusted_host_patterns` wird aus `DRUPAL_HOST` abgeleitet.
- Redis wird nur aktiviert, wenn die PHP-Erweiterung geladen, das Modul vorhanden und nicht gerade installiert wird; sonst Datenbank-Cache. `phpredis` ist per Build-Arg `INSTALL_PHPREDIS` abschaltbar.
- Private Dateien liegen im eigenen Volume `drupal_private` außerhalb des Webroots.
- nginx übernimmt Client-IP und Schema nur aus privaten Docker-Netzen (`set_real_ip_from`).
**Folgen:** Reproduzierbare Installation über `scripts/install-drupal.sh`. Der Redis-Zweig ist im Testlauf nur teilweise geprüft (siehe README, Teststand).
