# ADR-0004: Getrennte Datenbanken, Matrix als Profil
**Status:** akzeptiert · **Datum:** 2026-12-17
**Kontext:** Synapse unterstützt produktiv nur PostgreSQL (C-Collation nötig). Das Team hat Erfahrung mit MariaDB für Drupal.
**Entscheidung:** Zwei getrennte Instanzen: `drupal-db` = MariaDB 11.4 (utf8mb4, READ-COMMITTED, kein bekanntes Root-Passwort), `synapse-db` = PostgreSQL 16. Matrix-Dienste liegen im Compose-Profil `matrix` und sind optional startbar. *Ersetzt die frühere Annahme PostgreSQL für Drupal.*
**Folgen:** Zwei DB-Engines im Betrieb (Backups: `mariadb-dump` und `pg_dump`), dafür Drupal-Standardpfad und Teamwissen. Unabhängige Updates und Löschfristen.
