# ADR-0059: Theme dc_eu im Aussehen von drupal.de (themekit aus la_eu)

Status: akzeptiert (Dev) · Datum: 2026-12-19

## Kontext
Die Seite soll auf Wunsch genauso aussehen wie drupal.de und dasselbe Theme nutzen. drupal.de läuft mit dem Theme „themekit“ („Local Association (EU)“) aus dem Projekt `la_eu` (git.drupalcode.org/project/la_eu, Zweig 2.x, Stand 2026-12-04, Lizenz GPL-2.0-or-later). Ein erster Versuch als bloßes Farbschema in `dc_theme` war zu wenig und wurde wieder entfernt.

## Entscheidung
- Neues eigenes **Theme `dc_eu`** neben `dc_theme` (Basis `dc_theme`, damit alle Forum-Bausteine, Vorlagen und Komponenten erhalten bleiben). Es ist ein wählbares Theme, kein Farbschema.
- Aus `la_eu` übernommen wird das **fertig gebaute CSS und JS** von themekit (`dist/css`: global, header, menu, menu--main, menu--footer, footer-bottom; `dist/js/header.js`) samt Symbolschrift (icomoon). Es wird nichts neu gebaut.
- Nicht übernommen: **Classy** (gibt es in Drupal 12 nicht mehr im Kern), der **Google-Fonts-Import** (entfernt), das **Logo und die Bilder der Local Association/Drupal Association**, die Vorlagen für Fälle, Neuigkeiten und Partner.
- **Schrift Ubuntu** (Ubuntu Font Licence 1.0, Lizenztext liegt bei) wurde einmalig aus dem Repository `github.com/google/fonts` geladen und liegt selbst gehostet unter `dc_eu/fonts`. Es gibt keine Anfrage an fremde Server.
- `dc_eu/templates/layout/page.html.twig` baut Kopf (Marke, Suche, Konto, Glocke, Hauptnavigation) und Fuß im Aufbau von themekit; darunter bleiben Kategorien, Inhalt und rechte Spalte wie bei `dc_theme`. `css/eu-tokens.css` bildet Farben und Formen von drupal.de (eckig, flach, Ubuntu, Blau `#0678be`) auf die Design-Tokens des Forums ab; `css/eu-forum.css` passt Knöpfe (Großbuchstaben, Abstand), Karten, Tabellenköpfe und Listenpunkte an.
- Hell ist die einzige Fassung, wie auf drupal.de. Der Umschalter für Dunkel, Farbschema, Kontrast, Schriftgröße und Dichte gehört zu `dc_theme` und fehlt in `dc_eu`.
- Blöcke gehören zu einem Theme: `scripts/setup-theme-eu.sh` installiert `dc_eu`, kopiert die Blockplatzierung von `dc_theme` und setzt es auf Wunsch (`--default`) als Standard.
- Der Standard bleibt `dc_theme`; welches Theme live läuft, entscheidet das Team.

## Folgen
- Marke und Logos der Drupal Association/Local Association bleiben außen vor (ADR-0044/0046/0050); Kopf zeigt unsere Platzhalter-Marke.
- Die Übernahme ist ein Stand von 2026-12-04; Änderungen an drupal.de ziehen wir bei Bedarf von Hand nach (Quelle und Stand stehen in `dc_eu/README.md`).
- Im Browser geprüft (2026-12-19, Dev): Startseite, Frage mit Code, Bestenliste, Handbuch, Fragen-Editor (CKEditor), Konto-Bereich mit Abmelden, Glocke (Aufklappfeld), mobile Menü-Schaltfläche mit Vollbild-Menü (Navigation, Suche, Konto). Angemeldete Seiten wurden dafür mit geprüftem Zertifikat abgerufen und als Datei angesehen.
- Bekannt und offen: Der Menüpunkt „My account“ im Konto-Menü ist noch nicht übersetzt (gilt auch für `dc_theme`); Glocke und Konto-Bereich übernehmen die Formen, aber nicht jede Einzelheit von drupal.de; Seiten für Profil, Moderation und Verwaltung wurden nicht einzeln gesichtet.

## Nachtrag 2026-12-20
Der Startkasten zeigt wie drupal.de ein Foto im Sechseck mit Verlaufsrahmen (Formen aus themekit) statt des Logo-Rings. Abweichend von oben wird dafür ein Foto aus den Beispielinhalten übernommen (Pexels-Lizenz, siehe `dc_eu/README.md`); Logos bleiben außen vor.
Auch die Übersichtsseiten FAQ, Usergroups, Veranstaltungen, Handbuch, Ausschreibungen und Übersetzen zeigen ein Sechseck-Foto (Pexels, selbst gehostet); der Autor steht direkt am Bild, die Quellen in `dc_eu/README.md`.
