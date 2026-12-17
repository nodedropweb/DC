# ADR-0007: Caddy als Reverse-Proxy
**Status:** vorgeschlagen · **Datum:** 2026-12-17
**Kontext:** TLS, HSTS und Routing für Drupal und Matrix an einem Eingang.
**Entscheidung:** Caddy mit automatischem TLS; Synapse-Admin-API (`/_synapse/admin`) wird extern gesperrt.
**Alternativen:** Traefik (mehr Dynamik, mehr Konfiguration), nginx (manuelles TLS).
**Folgen:** Einfache Konfiguration. Falls bereits ein Proxy existiert, entfällt `compose/proxy.yaml`.
