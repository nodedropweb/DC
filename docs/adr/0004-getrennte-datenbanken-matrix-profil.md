# ADR-0004: Getrennte Datenbanken, Matrix als Profil
**Status:** vorgeschlagen · **Datum:** 2026-12-17
**Kontext:** Synapse unterstützt produktiv nur PostgreSQL und braucht C-Collation; Drupal läuft ebenfalls auf PostgreSQL.
**Entscheidung:** Zwei getrennte PostgreSQL-16-Instanzen (`drupal-db`, `synapse-db`), eine Engine für beide (ein Betriebswissen). Matrix-Dienste liegen im Compose-Profil `matrix` und sind optional startbar.
**Folgen:** Unabhängige Backups, Updates und Löschfristen; höherer Speicherbedarf als eine Shared-Instanz. *Offen:* MariaDB statt PostgreSQL für Drupal (siehe README, Fragen).
