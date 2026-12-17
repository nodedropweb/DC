# ADR-0008: Projektentscheidungen aus der Klärungsrunde (Schritt 1)
**Status:** akzeptiert · **Datum:** 2026-12-17
Entschieden vom Auftraggeber per Auswahldialog:

| Thema | Entscheidung | Konsequenz |
|---|---|---|
| Datenbank Drupal | MariaDB | siehe ADR-0004 |
| Frontend | Drupal-Theme mit Single Directory Components (SDC), kein Decoupled-Frontend | Kein `frontend`-Dienst; Interaktivität (Votes, Live-Updates) als progressive Verbesserung |
| Matrix-Föderation | Dauerhaft aus | Fest in ADR-0006; Änderung nur per neuer ADR |
| Matrix-Konten | SSO mit Drupal als OIDC-Identity-Provider | Synapse nutzt `oidc_providers`; Registrierung und Passwörter bleiben bei Synapse aus; Löschung zentral in Drupal (Schritt 3) |
| Hosting | Single-Host Docker Compose | Caddy bleibt im Stack; keine Swarm/K8s-Artefakte |
| Drupal-Basis | Drupal 11 vanilla (`drupal/recommended-project`) + Recipes | Keine Distribution; Funktionen als Recipes/Config |
| Migration | Keine, Neustart – **ersetzt durch [ADR-0027](0027-altbestand-archiv-import.md)** (Archiv-Import aus öffentlichen Seiten) | Keine Migrate-Pipeline aus der Datenbank (kein DB-Zugriff), kein Nutzer-Import |
| Last | Klein, bis ca. 1.000 Nutzer | Synapse ohne Worker; Limits für ca. 4 vCPU / 8 GB RAM |
| Domain | Platzhalter `*.localhost` | **Vor Produktivstart festlegen**; der Matrix-`server_name` ist unveränderlich, Matrix-Daten bis dahin als wegwerfbar behandeln |
