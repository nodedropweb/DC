# ADR-0053: Deutsche Termine von Drupical übernehmen

Status: akzeptiert (Dev) · Datum: 2026-12-19

## Kontext
Veranstaltungen sollen nicht alle von Hand eingetragen werden. Drupical sammelt die Termine von drupal.org und bietet sie als offenen Datenstrom (`api.drupical.com/data/events.json`).

## Entscheidung
- Einmal täglich (Cron) ruft der **Server** den Datenstrom ab. Es werden keine Angaben von Mitgliedern oder Besuchern übertragen; Drupical sieht nur die Server-Adresse. Abschaltbar mit `dc_events.settings: drupical_import`.
- Übernommen werden Termine, deren Land in `dc_events.settings: countries` steht (Standard: `Germany`), die nicht länger als einen Tag vorbei sind, mit https-Adresse ohne Zugangsdaten und Port. Termine ohne Landesangabe (zum Beispiel Online-Treffen) werden nicht übernommen.
- Art aus dem Drupical-Typ (Camp und Con: Konferenz, Treffen, Contribution: Sprint, Training), Format „Vor Ort“, Ort aus der Stadt, Link zur Terminseite. Importierte Termine gehören dem anonymen Benutzer, sind veröffentlicht und nennen die Quelle im Text.
- Wiederholter Abruf legt nichts doppelt an (Erkennung über die Termin-Adresse) und aktualisiert Titel, Zeit und Ort. Von Mitgliedern angelegte Termine mit gleicher Adresse werden nie überschrieben. Schlägt der Abruf fehl, wird nur gewarnt.

## Folgen und Tests
- Update `dc_events_update_10001` legt die Einstellungen an.
- Kernel-Tests (3): unsichere oder unvollständige Einträge, nur deutsche und künftige Termine, Aktualisierung ohne Doppelte, Mitglieds-Termine bleiben, Abruffehler und ungültiges JSON. dc_events insgesamt 10 Tests grün.
- Echter Abruf auf der Dev-Seite: 2 Termine angelegt (Contribution Weekend und Drupalcamp München 2027), 34 übersprungen.
- Offen: Termine ohne Land, Österreich und Schweiz, Karte, Übernahme der Usergroup-Zuordnung.

## Nachtrag: einmaliger Archiv-Import deutscher Termine (2026-12-19)
- Drupical liefert nur kommende Termine. Für die vergangenen wurde **einmalig** die offene drupal.org-Schnittstelle (`api-d7/node.json?type=event`) abgefragt: 40 Seiten zu je 50 Terminen mit 1,2 Sekunden Pause, ohne Zugangsdaten. Gefiltert wurde auf das Land `DE` (145 von 1 981 Terminen). Es gibt keinen Dauerbetrieb dafür.
- Übernommen wurden vergangene Termine mit Status „bestätigt“ oder „abgeschlossen“ (137, von 2009 bis Dezember 2026, vor allem Treffen, Camps, Contribution-Tage). Nur vorgeschlagene (6) und noch nicht beendete (2) wurden ausgelassen. Der Rest der Behandlung ist wie beim täglichen Import (anonymer Besitzer, keine Doppelten über die Termin-Adresse, Mitglieds-Termine bleiben unberührt).
- Neu in `Drupical`: `importRecords()` (auch mit `$includePast`), Format (vor Ort, online, hybrid) und weitere Arten (meetup, sprint). Kernel-Test: Archiv-Import nimmt vergangene deutsche Termine nur auf Wunsch; dc_events jetzt 12 Tests grün.

