# ADR-0021: Docker-Lauf – Befunde und Korrekturen

Status: akzeptiert · Datum: 2026-12-17

## Kontext
Erster Gesamtlauf von Forum, Votes, Profil, FAQ, SSO und Benachrichtigungen im Compose-Stack (MariaDB 11.4, nginx, Caddy, Redis, Synapse 1.120, Drupal 11.5.1).

## Ergebnis
- Alle acht Dienste `healthy`; Synapse startet nur mit dem Dev-Overlay (`-f compose.yaml -f compose.dev.yaml`), weil es sonst der Caddy-CA nicht vertraut und die OIDC-Schlüssel nicht laden kann.
- Browser-Durchlauf über `https://drupal.localhost` gegen MariaDB: Frage stellen, zwei Antworten, voten, akzeptieren, Listen, Profil (Reputation 25, Badges) – identisch zum SQLite-Lauf. Admin-Bereich und Statusbericht laden.
- Php → Synapse über `bridge-matrix` erreichbar (`/health` 200).

## Befunde und Korrekturen
1. **Datenschutz:** Das Update-Modul und der Sicherheitshinweis-Feed des Kerns (`system.advisories`, `psa.json`) fragten bei jedem Cron `updates.drupal.org` an. Beide sind jetzt aus (`scripts/setup-community.sh`). Sicherheitsupdates werden per `composer audit` geprüft.
2. **Obsolete Kernteile (Drupal 11.5):** Das Modul `sdc` ist obsolet (Funktion im Kern) → Abhängigkeiten und Deinstallation entfernt. Das Admin-Theme Claro ist veraltet → `default_admin`.
3. **Offen:** Basistheme `stable9` ist als veraltet markiert (entfällt mit Drupal 12) → vor dem Umstieg eigenes Basistheme ohne Stable.

## Nicht geprüft
- **Redis als Cache:** In der Sandbox ist die PHP-Erweiterung phpredis nicht installierbar (`INSTALL_PHPREDIS=0`); der Redis-Cache-Pfad lief nicht (Redis-Dienst selbst `healthy`, Passwort-Pflicht geprüft). Muss auf einem Host mit Internetzugang zu PECL getestet werden.
- Vollständiger SSO-Login in Matrix (Element) und Zustellung einer Matrix-Nachricht; nur Dienste und Konfiguration geprüft.
