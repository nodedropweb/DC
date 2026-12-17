# ADR-0020: Deutsche Oberfläche ohne Abruf externer Übersetzungsserver

Status: akzeptiert · Datum: 2026-12-17

## Kontext
Eigene Texte (Theme, Module) sind deutsch, aber Drupal-Kern-Texte („Add new comment“, „Save“, „Edit“) erschienen englisch. Die üblichen deutschen Kernübersetzungen kommen von localize.drupal.org; das Update-Modul würde dafür regelmäßig externe Server anfragen (Datenschutz, Netzfreigaben).

## Entscheidung
- Modul `dc_de`: legt Sprache `de` an, setzt sie als Standard **ohne URL-Präfix** (`/fragen`, nicht `/de/fragen`), Zeitzone `Europe/Berlin`, Wochenstart Montag, Datumsformat `TT.MM.JJJJ - HH:MM`.
- Übersetzungen liegen **im Repository** (`translations/de.po`) und werden beim Installieren (und per `update_10001`) importiert. Kein Abruf externer Server, keine Locale-Update-Automatik.
- Die Liste entstand aus dem Browser-Durchlauf: Drupal merkt sich nicht übersetzte Quelltexte (`locales_source`), diese wurden gesammelt und übersetzt.

## Folgen
- Nur die tatsächlich sichtbaren Texte (≈70) sind übersetzt; Admin-Oberflächen bleiben teils englisch. Neue Texte: Seite aufrufen, fehlende Quelltexte aus `locales_source` in die `.po` nehmen.
- Monats-/Wochentagsnamen sind nicht übersetzt, weil das Datumsformat rein numerisch ist.
- Kernel-Test `GermanUiKernelTest`.
