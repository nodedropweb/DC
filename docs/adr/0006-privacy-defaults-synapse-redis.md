# ADR-0006: Privacy-Defaults für Synapse und Redis
**Status:** vorgeschlagen · **Datum:** 2026-12-17
**Kontext:** Privacy by Design verlangt datensparsame Voreinstellungen.
**Entscheidung:** Synapse: Föderation aus (leere Whitelist, kein Key-Server), keine Statistik-Meldung, Presence aus, Registrierung aus (Konten kommen aus Drupal), Nutzerverzeichnis nur für gemeinsame Räume, Retention max. 365 Tage, IP-Daten 28 Tage, Räume beim Verlassen vergessen. Redis: reiner Cache, keine Persistenz (`--save ""`, kein AOF), Passwort-geschützt, LRU.
**Folgen:** Weniger Datenspuren; Föderation später bewusst per eigener ADR aktivieren. Cache-Verlust bei Neustart ist akzeptiert.
