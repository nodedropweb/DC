# ADR-0015: Frontend als SDC-Theme `dc_theme` mit Vote-Komponente

Status: akzeptiert · Datum: 2026-12-17

## Kontext
ADR-0008: Frontend = Drupal-Theme mit Single Directory Components (kein Headless). ADR-0014 liefert die Logik (Votes, Akzeptierung).

## Entscheidung
- Theme `web/themes/custom/dc_theme`, Basis `stable9` (stabile Markup-Basis, keine Olivero-Abhängigkeit); eigene Templates und Komponenten.
- Komponente `dc_theme:vote-buttons` (Props per Schema validiert): Summe, ▲/▼, „akzeptiert“. Nur **Summen** und das *eigene* Votum werden übergeben, nie Einzelvotes.
- `dc_community` liefert die Komponente per `preprocess_comment` als `dc_votes`; `comment.html.twig` des Themes gibt sie aus.
- Aktionen sind **POST-Formulare mit echten Buttons** (funktioniert ohne JavaScript, Tastatur/Screenreader: `aria-pressed`, sichtbare Textalternativen, Fokus-Stil). Routen verlangen Berechtigung und **CSRF-Token**; Rechte: `vote on answers`, `accept answers`.
- Regeln serverseitig erzwungen (Controller + `VoteManager`/`AcceptedAnswer`): anonym, Selbstbewertung und Fremd-Akzeptierung abgelehnt; Buttons werden nur bei Berechtigung gerendert.
- Caching: Komponente variiert nach `user`; Tags `dc_community:votes:<cid>` (bei Vote-Insert/-Delete invalidiert) und `node:<nid>` (Akzeptierung).

## Privacy by Design
- **Keine externen Ressourcen**: Systemschriften, kein CDN, kein Tracker; Ressourcen kommen nur von der eigenen Domain.
- Kein Einzel-Vote öffentlich, kein IP-Hash (ADR-0014).

## Konsequenzen / Offen
- Verifikation bisher über Kernel-Tests (Rendering je Rolle, CSRF-Token in der URL, Controller-Regeln, Cache-Invalidierung; Fehler per Mutation geprüft). **Nicht** im Browser/Stack getestet; `scripts/setup-community.sh` ungetestet.
- Noch zu bauen: Fragenliste/Startseite (Views), Frageformular, Sortierung nach Votes (akzeptierte zuerst), Profilanzeige der Reputation, Barrierefreiheits-Prüfung im Browser.
