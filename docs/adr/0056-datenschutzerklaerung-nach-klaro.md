# ADR-0056: Datenschutzerklärung nach Klaro, Handbuch und Suche

Status: akzeptiert (Dev) · Datum: 2026-12-19

## Kontext
Die Datenschutzerklärung (ADR-0034) stammte aus der Zeit vor dem Handbuch. Sie behauptete, die Seite lade nichts von fremden Servern und brauche kein Cookie-Banner. Mit dem Handbuch (ADR-0052) und Klaro (ADR-0054) stimmt das so nicht mehr.

## Entscheidung
- Neuer Abschnitt „Externe Inhalte im Handbuch (nur mit deiner Zustimmung)“: YouTube über `youtube-nocookie.com`, Bilder von fremden Servern, Standard aus, Einwilligung nach Art. 6 Abs. 1 lit. a DSGVO und § 25 TDDDG, Widerruf über den Fußzeilen-Link „Datenschutz-Einstellungen“.
- Der Abschnitt zu Cookies nennt das Cookie `klaro` (nur nach einer Auswahl, 180 Tage, ohne Kennung) und sagt, dass kein Banner erscheint. Der alte Satz „Ein Cookie-Banner ist daher nicht nötig“ entfällt.
- Handbuch-Beiträge stehen bei den öffentlichen Beiträgen, die Suche nennt das Handbuch, und die Termine von drupal.org und Drupical werden als serverseitiger Abruf ohne Daten der Besucher erwähnt.
- Rechtlich offene Punkte bleiben als `[PLATZHALTER: …]` stehen: Anbieterangaben und Drittlandübermittlung bei YouTube sowie die Frage, ob die beiden notwendigen Speicherungen (Sitzung, Darstellung) ohne Einwilligung auskommen. Der Entwurfshinweis bleibt, bis das geprüft ist.
- Die Sätze stehen in `dc_pages/data/datenschutz-nachtrag.yml` und werden für neue Seiten in `datenschutz.html` übernommen. Für bestehende Seiten ersetzt `dc_pages_update_10002` nur bekannte, unveränderte Sätze und meldet von Hand geänderte; die Redaktion wird nicht überschrieben.

## Folgen
- Wird ein weiterer externer Dienst in Klaro eingerichtet, muss der Abschnitt ergänzt werden. Der Kernel-Test prüft, dass die Erklärung die Stichworte enthält und dass das Update genau einmal wirkt und Handgeändertes schont.
- Die Erklärung ersetzt keine Rechtsberatung.
