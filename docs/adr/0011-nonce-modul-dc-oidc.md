# ADR-0011: Eigenes Modul `dc_oidc` ergänzt den OIDC-nonce
**Status:** akzeptiert · **Datum:** 2026-12-17
**Kontext:** Synapse (Authlib) erzwingt den `nonce` im ID-Token; `simple_oauth` 6.1.5 liefert ihn nicht (ADR-0010). Auftraggeber wählte ein eigenes Mini-Modul statt Patch oder anderem IdP.
**Entscheidung:** `drupal/web/modules/custom/dc_oidc`:
- Dekoriert `simple_oauth.repositories.auth_code`: beim Anlegen des Auth-Codes wird der `nonce` des Authorize-Requests (nur druckbares ASCII, max. 255 Zeichen) in einem ablaufenden Key-Value-Store (600 s) unter der Code-ID abgelegt; beim Einlösen (Widerruf des Codes) wird er **einmalig** entnommen und gelöscht.
- Ein `ServiceProvider` ersetzt `simple_oauth.server.response_type` durch `NonceIdTokenResponse`, die den `nonce` als Claim ins ID-Token schreibt.
- Keine Persistenz über die Code-Lebensdauer hinaus, keine Personendaten.
**Alternativen:** Composer-Patch (bricht bei Updates), anderer IdP (zusätzlicher Dienst).
**Folgen:** Wartungspflicht bei `simple_oauth`-Updates (Dekorator hängt an Servicenamen und der geschützten Methode `getBuilder`). Upstream-Beitrag auf drupal.org wäre sinnvoll; dann entfällt das Modul. Der Unit-Test `NonceStoreTest` liegt bei, wurde aber in der Sandbox **nicht ausgeführt** (PHPUnit/`core-dev` ließ sich dort nicht installieren); die Funktion ist per Browser-Ende-zu-Ende-Test belegt.
