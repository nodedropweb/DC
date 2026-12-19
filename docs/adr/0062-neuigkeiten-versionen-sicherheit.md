# ADR-0062: Neuigkeiten, Versionen und Sicherheitsmeldungen auf der Startseite

Status: akzeptiert · Datum: 2026-12-19

## Kontext
Das bisherige Drupal Center zeigt neue Drupal-Versionen ganz oben und Sicherheitsmeldungen in der Seitenleiste; Admins schreiben dazu Artikel. Das Original nutzt das Aggregator-Modul (seit Drupal 10 nicht mehr im Kern) mit 16 Feeds. Zwölf davon kamen von groups.drupal.org, das abgeschaltet ist.

## Entscheidung
Eigenes Modul `dc_news` statt Aggregator:
- Stündlicher Abruf von vier öffentlichen Feeds (Core-Releases; Sicherheit Core, Contrib, PSA). Nur Titel, Datum und Link auf drupal.org; Dokumente mit DOCTYPE werden verworfen. Fällt eine Quelle aus, bleibt ihr letzter Stand stehen.
- Inhaltstyp `news` mit der Rolle „Redaktion“; angeheftete Artikel stehen oben, alle unter `/neuigkeiten`.
- Zwei Blöcke: Versionen und Artikel oben auf `/fragen`, Sicherheitsmeldungen in der rechten Spalte.

## Datenschutz
Nur der Server ruft drupal.org ab, ohne Angaben von Mitgliedern. Browser laden nichts von dort, solange niemand einen Link anklickt.

## Offen
Usergroup- und Camp-Feeds sind zurückgestellt. Ein RSS-Feed der eigenen Neuigkeiten fehlt noch.
