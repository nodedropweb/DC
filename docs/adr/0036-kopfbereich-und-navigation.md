# ADR-0036: Kopfbereich der Fragenliste, Hauptnavigation und Zweitnavigation

Status: akzeptiert (Dev) · Datum: 2026-12-19

## Kontext
Die Startseite (`/fragen`) begann sofort mit der Themenliste; eine Einladung zum Fragen, eine große Suche und ein Eindruck vom Umfang fehlten (Wunsch aus ADR-0035, „Offen“). Außerdem hatte das Theme nur Kopfzeile, Kategorien-Leiste und Fußzeile: FAQ und Usergroups waren nur über Randlinks erreichbar, und es gab weder die in Drupal üblichen Regionen für Haupt- und Zweitnavigation noch Menüblöcke dafür.

## Entscheidung
**Kopfbereich** (Komponente `dc_theme:hero`, nur auf `/fragen`):
- Volle Form auf der ersten Seite ohne Filter: eine H1 („Drupal-Fragen, auf Deutsch beantwortet“), ein Satz Erklärung, große Suche (GET auf die Suche, nur wenn `dc_search` aktiv ist), Aktionen und drei Zahlen (Fragen, Antworten, gelöst).
- Kompakte Form (nur H1 „Fragen“ und Aktion) bei Filtern (`f`, `v`) und auf Folgeseiten, damit die Liste oben bleibt.
- Aktionen: wer Fragen stellen darf, sieht „Frage stellen“ (einmal, nicht doppelt); Gäste sehen „Registrieren“ (nur wenn die Registrierung offen ist, ADR-0028) und „Anmelden“.
- Zahlen kommen aus dem Dienst `dc_forum.stats`: nur veröffentlichte Fragen, Antworten zu veröffentlichten Fragen und Fragen mit angenommener Antwort; keine personenbezogenen Daten. Ohne Fragen werden keine Nullen gezeigt. Cache-Tags `node_list:question`, `comment_list`.
- Der Seitentitel-Block entfällt auf `/fragen` (der Kopfbereich ist die H1); Kategorieseiten behalten ihn.
- Optik: Verlaufsfläche mit Leuchten und feinem Punktraster, Zahlen im Verlaufsakzent, Fallbacks für `forced-colors`; alles aus den Tokens von ADR-0035.

**Haupt- und Zweitnavigation:**
- Neue Theme-Regionen `primary_menu` (Hauptnavigation, zweite Zeile unter der Kopfzeile) und `secondary_menu` (Konto-Links neben Suche und Umschalter).
- Menüblöcke in der Theme-Konfiguration: Menü „Hauptnavigation“ in `primary_menu`, Menü „Konto“ (Anmelden/Registrieren, nach der Anmeldung Konto/Abmelden) in `secondary_menu`. Beide lassen sich im Block-Layout verschieben oder ersetzen. Ohne Block fällt die Kopfzeile auf den bisherigen Anmelden-Link zurück.
- Die Kopfzeile ist eine Komponente mit zwei Slots (`primary_nav`, `secondary_nav`); die Seitenvorlage füllt sie aus den Regionen. Die Hauptnavigation scrollt auf dem Handy waagerecht, die aktive Seite ist markiert.
- Menüpunkte kommen aus den Modulen: Fragen (`dc_forum`), FAQ (`dc_faq`), Usergroups (`dc_usergroups`), „Über Drupal Center“ (`dc_pages`, `/infos`). Weitere Punkte legt das Team unter Struktur → Menüs an.
- Update `dc_forum_update_10003` legt die beiden Blöcke auf bestehenden Seiten an und lässt vorhandene (auch verschobene) Blöcke unberührt. Er steht im Forum-Modul, weil Drupal Updates eines Themes nicht ausführt, das schon vor seiner `.install`-Datei installiert war.

## Datenschutz und Barrierefreiheit
Keine neuen Daten, Dienste oder Schriften. Die Suche im Kopfbereich ist ein normales GET-Formular mit sichtbar versteckter Beschriftung; Hauptnavigation und Konto sind Navigations-Landmarken mit Namen, die aktive Seite trägt `aria-current`. Es gibt genau eine H1 je Seite.

## Prüfung
Kernel-Tests (37 Tests, alle grün): Zahlen ignorieren Entwürfe und unveröffentlichte Antworten, Kopfbereich voll/kompakt, genau eine H1 und eine „Frage stellen“-Schaltfläche, Registrierungsregel, keine Nullen ohne Fragen, Kategorieseite ohne Kopfbereich, Regionen und Blöcke vorhanden, Update legt fehlende Blöcke an und lässt verschobene stehen. Im Dev-Stack mit Demodaten (danach gelöscht) in Dunkel und auf 375 px angesehen; FAQ-Seite und Navigation zeigen die aktive Seite. Als Testinhalt liegen auf der Dev-Seite fünf FAQ-Einträge zu Drupal 10, 11 und 12 (Neuerungen, Support-Zeiträume, Updates 10→11 und 11→12) mit Quellenangabe; sie stehen nur in der Dev-Datenbank, nicht im Repository.

## Offen
- Die Zahlen sind live aus der Datenbank (leichte Abfragen, Cache über Tags); bei sehr vielen Beiträgen ggf. zwischenspeichern.
- Menüpunkt „Über Drupal Center“ zeigt auf einen Platzhalter-Text (ADR-0034), bis das Team ihn füllt.
- Hellmodus, Safari/Firefox und axe-Prüfung des neuen Kopfbereichs vor dem Livegang.
- Die FAQ-Texte zu Drupal 11/12 bei jedem Release prüfen (Stand Dezember 2026); PHP- und Datenbank-Mindestversionen für Drupal 12 fehlen noch.
