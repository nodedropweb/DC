# ADR-0065: Externe Videos und Bilder in Fragen und Antworten

Status: akzeptiert · Datum: 2026-12-19

## Kontext
Mitglieder wollen Videos und Bilder in Beiträge einfügen. Hochladen soll es nicht geben, und ohne Zustimmung darf nichts von fremden Servern geladen werden (ADR-0052).

## Entscheidung
- Modul `dc_media`: zwei Editor-Knöpfe („YouTube-Video“, „Bild per Link“) im Format `forum_html`.
- Gespeichert wird nur ein Link in eigener Zeile, kein neues HTML. Ein Filter zeigt ihn als Klick-zum-Laden-Anzeige des Handbuchs. Auch von Hand eingefügte Links wirken so; benannte Links und Links im Fließtext bleiben Links.
- „Video laden“ / „Bild laden“ lädt einmalig. „Immer erlauben …“ öffnet das Einwilligungs-Fenster; geladen wird erst nach dem Speichern dort (gilt auch im Handbuch).
- Das Einwilligungs-Fenster (Klaro) nutzt die Farben des Themes.

## Folgen
- Bilder haben keine Beschreibung für Screenreader.
- Fremde Bilder und Videos können verschwinden oder sich ändern; Moderation entscheidet nach dem Ziel des Links.
- Das Theme `dc_eu` hat das angepasste Klaro-Fenster nicht.
