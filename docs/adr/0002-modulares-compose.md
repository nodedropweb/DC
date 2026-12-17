# ADR-0002: Modulare Compose-Struktur via `include`
**Status:** vorgeschlagen · **Datum:** 2026-12-17
**Kontext:** Drupal, Datenbank, Redis, Synapse und Proxy haben unterschiedliche Lebenszyklen und Verantwortliche.
**Entscheidung:** `compose.yaml` bindet pro Verantwortungsbereich eine Datei unter `compose/` per `include:` ein (Compose ≥ 2.20). Netzwerke, Secrets und Volumes sind zentral in der Wurzeldatei definiert. Image-Versionen werden über `.env` gepinnt, nie `latest`.
**Alternativen:** Eine große Datei (unübersichtlich); mehrere `-f`-Overrides (reihenfolgeabhängig, fehleranfällig).
**Folgen:** Module einzeln lesbar und prüfbar (`docker compose config`). Erfordert aktuelles Docker Compose.
