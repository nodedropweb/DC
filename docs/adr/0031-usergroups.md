# ADR-0031: Liste der Drupal-Usergroups (Seite /usergroups)

Status: akzeptiert (Dev), Pflege offen · Datum: 2026-12-18

## Kontext
Der Bestand drupalcenter.de führt unter `/links` einen Abschnitt „Deutschsprachige Drupal-Usergroups“ (22 Einträge, alle auf `groups.drupal.org`). Er ist veraltet. Geprüfte Quellen für eine aktuelle Liste:

- **drupal.org, „Find an event to attend“** (Stand 12.12.2026, „No known problems“): nennt für den deutschsprachigen Raum Berlin, Bodensee/Konstanz, München, Ruhr, Österreich (Wien) und die Schweiz, dazu den Drupal e.V. Das ist die **einzige als aktuell geführte Quelle**.
- **Ticket `german_community` #2982080** „[Liste] Drupal Usergroups“: ausführlichere Liste von 2018, zuletzt bearbeitet am 18.06.2026, am 12.12.2026 mit der Begründung geschlossen, Teile seien veraltet und der aktuelle Ort sei die drupal.org-Seite. Einige Gruppen sind dort als „derzeit nicht wirklich aktiv“ markiert.
- **Bestandsliste drupalcenter.de/links:** nur ergänzend; bei der Auslese war das Seitenmarkup ab „Rhein-Main“ fehlerhaft, die Angaben sind daher nicht vollständig belegt. Einen Anker `#dugs` gibt es nicht, der Abschnitt hat die Überschrift „Deutschsprachige Drupal-Usergroups“.

## Entscheidung
- **Inhaltstyp `usergroup`** (Modul `dc_usergroups`) mit den Feldern Land (DE/AT/CH), Aktivität, Links (nur http/https, mehrere), Quelle und Stand. Die Liste ist **redaktionell pflegbar** (Rolle `usergroup_editor`, kein Code nötig), wie die FAQ (ADR-0016).
- **Seite `/usergroups`** (Menüpunkt „Usergroups“) mit Theme-Komponente `usergroup-card`: gruppiert nach Land, Aktive zuerst, dann „Aktivität nicht geprüft“, dann „Derzeit ruhend“. Unveröffentlichte Einträge bleiben verborgen.
- **Drei Aktivitätsstufen statt einer einfachen Liste:** `active` (auf drupal.org geführt), `unverified` (nur in der älteren Liste, Aktivität nicht geprüft), `dormant` (in der älteren Liste als nicht aktiv markiert). Jeder Eintrag nennt seine **Quelle und den Stand**, damit niemand eine Behauptung liest, die wir nicht belegen können.
- **Startdaten** (`data/usergroups.yml`, 18 Einträge, werden bei der Installation einmalig angelegt, danach nur noch über die Oberfläche geändert): 6 als `active` (Berlin, Bodensee, München, Ruhrgebiet, Österreich, Schweiz), 7 als `unverified` (Dresden, Düsseldorf, Frankfurt/Rhein-Main, Hamburg, Hannover, Karlsruhe, Thüringen), 5 als `dormant` (Mecklenburg-Vorpommern/Rostock, Rhein-Neckar, Rheinland, Saarland, Stuttgart/Baden-Württemberg).
- **Nicht übernommen:** Gruppen, die nur in der Bestandsliste stehen (Bamberg/Nürnberg, Freiburg, Harz, Leipzig, Münster, Ulm, Rheinland-Pfalz), weil für sie keine aktuelle Quelle vorliegt. Sie lassen sich bei Bedarf nachtragen. Ebenfalls nicht übernommen: X/Twitter-Links aus dem Ticket, die Einladungs-Links der Slack-Gruppen (laufen ab) und der Drupal e.V. (ein Verband, keine Usergroup).
- Einrichtung: `scripts/setup-usergroups.sh` (idempotent).

## Geprüft (Dev-Stack)
- Kernel-Test `UsergroupsKernelTest` (5 Tests, 154 Assertions): Gruppierung und Reihenfolge, Entwürfe verborgen, interne Links (`internal:`) herausgefiltert (die Beschränkung auf http/https gilt im Code für alle Schemata, getestet ist `internal:`), `rel="noopener noreferrer nofollow"`, Startdaten gültig (Quelle und Links je Eintrag, nur http/https) und wiederholbar, Rolle ohne `administer nodes` und `administer users`.
- Seite `/usergroups` antwortet mit 200 und listet die 18 Einträge in der erwarteten Reihenfolge. Anonym darf niemand Einträge anlegen (403). Die Redaktionsrolle erreicht `/node/add/usergroup` und `/admin/content`, nicht `/admin/people`, `/admin/config`, `/admin/modules` (403).

## Datenschutz
- Es werden **keine personenbezogenen Daten** verarbeitet: Namen von Städten und Regionen, öffentliche Links. Keine Einbettung, kein Nachladen von Fremdinhalten; Links öffnen nur auf Klick. Externe Seiten (Meetup, Bluesky, Mastodon, groups.drupal.org) erfahren erst dann etwas über den Besucher.
- Die Bluesky- und Mastodon-Adressen gehören nach ihren Namen zu Gruppen (`drupal.berlin`, `drupalruhr`, `drupalUG`), nicht zu Privatpersonen; ob das stimmt, ist nicht geprüft. Bei Zweifel entfernen.
- Verarbeitungsverzeichnis: keine neue Tätigkeit nötig.

## Offen
- Aktivität der `unverified`-Gruppen bei den Gruppen erfragen; „Aktiv (bestätigt)“ erst setzen, wenn sie bestätigt ist.
- **Widersprüchliche Angabe München:** Das Ticket nennt `dugmuc.de`, drupal.org `drupal-usergroup-muenchen.de`. Übernommen ist die drupal.org-Adresse.
- Pflegeprozess festlegen (wer prüft die Liste wie oft; Hinweis auf drupal.org-Seite als Gegenprobe).
- Die Seite `/links` des Bestands hat weitere Abschnitte, die noch fehlen (siehe Lückenliste).
- Usergroup-Einträge sind noch nicht im Suchindex (ADR-0030).
