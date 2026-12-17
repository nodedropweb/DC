# ADR-0003: Netzwerksegmentierung
**Status:** vorgeschlagen · **Datum:** 2026-12-17
**Kontext:** Datenhaltung und Chat enthalten personenbezogene Daten; Seitenbewegung zwischen Containern soll minimal sein.
**Entscheidung:** Getrennte Netze: `edge` (Proxy↔Web), `app` (nginx↔php), `data-drupal` (php↔DB/Redis), `data-matrix` (Synapse↔DB), `bridge-matrix` (nur php↔Synapse), `egress` (Internetausgang). Alle außer `edge`/`egress` sind `internal: true`. Datenbanken und Redis haben keinen Internetzugang und keinen Host-Port. Container laufen mit `cap_drop: ALL` und `no-new-privileges`.
**Folgen:** Drupal erreicht Synapse nur über die definierte Brücke. Mehr Netze = etwas höhere Komplexität.
