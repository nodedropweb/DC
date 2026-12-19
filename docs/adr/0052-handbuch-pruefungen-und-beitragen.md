# ADR-0052: Handbuch mit Medienlinks, Prüfungen und „Inhalt hinzufügen“

Status: akzeptiert (Dev) · Datum: 2026-12-19

## Kontext
Das ursprüngliche Drupal Center hatte ein Handbuch, in dem Interessierte Tipps und Tricks zu Drupal einreichten. Das soll schneller und übersichtlicher werden. Mitglieder sollen YouTube-Videos und extern gespeicherte Bilder **verlinken** können, aber nur angemeldet, und der Server soll nicht mit Dateien zugemüllt werden. Außerdem fehlten ein sichtbarer Weg für die Moderation zu offenen Prüfungen und ein Weg zum Beitragen für Mitglieder.

## Entscheidung
**Handbuch (`dc_handbook`)**
- Inhaltstyp „Handbuch-Beitrag“ mit Thema, Kurzfassung (200 Zeichen), Text, Drupal-Versionen und bis zu acht Medienlinks. Seite `/handbuch` mit Themenfilter und Seitenaufteilung; Menüpunkt „Handbuch“.
- Neue Beiträge sind **unveröffentlicht** und erscheinen erst, wenn die Moderation sie freigibt (`/handbuch/pruefen`, Recht „review guides“). Ändert ein Mitglied einen veröffentlichten Beitrag (Titel, Text, Kurzfassung, Thema, Medien), wird er erneut geprüft. Die Moderation veröffentlicht Änderungen direkt.
- **Medien nur als Links, nichts wird hochgeladen.** Erlaubt sind https-Adressen ohne Zugangsdaten und ohne Port (nur 443) mit gültigem Rechnernamen, keine IP-Adressen und kein `localhost`. Bilder: png, jpg, jpeg, webp, gif (kein SVG wegen Skripten). Videos: nur YouTube (watch, youtu.be, shorts, embed, live); eingebettet wird ausschließlich über `youtube-nocookie.com`.
- **Datenschutz:** Im ausgelieferten HTML steht kein `iframe` und kein fremdes `img`. Platzhalter laden Bild oder Video erst nach einem Klick („Alle laden“ lädt alle). Bilder mit `referrerpolicy="no-referrer"`, Videos in einem `sandbox`-iframe. Erst der Klick gibt die IP-Adresse an Dritte.
- Das Abzeichen „Handbuch-Autor“ zählt veröffentlichte Beiträge.

**Textformat „Handbuch“ (`handbook_html`)**
- Eigenes Format mit CKEditor 5: Überschriften 2 bis 4, fett, kursiv, Code, Link, Listen, Zitat, Codeblock (14 Sprachen), Tabelle, Trennlinie, Rückgängig und der Vollbild-Knopf aus dem Drupal-Modul `ckeditor5_fullscreen` (Version 1.0). Kein Bild-Upload, keine Frames, keine Inline-Stile. Links bekommen `rel="nofollow"`. Das Beitragsformular bietet nur dieses Format an.

**Prüfungen und Beitragen**
- `/pruefungen` fasst offene Prüfungen zusammen (angegebene Projekte, Übersetzer-Profile, neue Handbuch-Beiträge). In der Kopfzeile erscheint für berechtigte Personen „Zu prüfen (n)“. Mitglieder sehen keine Zahl.
- Block „Inhalt hinzufügen“ in der rechten Spalte: Angemeldete sehen nur, was sie anlegen dürfen (Frage, Handbuch-Beitrag, Veranstaltung, Ausschreibung). Gäste sehen eine Einladung zum Anmelden. Nicht auf Bearbeiten-, Admin- und Anmeldeseiten. Alle Blöcke der rechten Spalte sind beschriftete Karten.
- Die Projektliste der Moderation hat Filter (Stand, Art, Rolle, Mitglied oder Projekt).

**Ausblick (nicht gebaut)**
Sollen später weitere Videodienste eingebettet werden, kommen die Drupal-Module Klaro (Einwilligung) und Better Embed (Vorschau, Laden auf Klick) dazu, beide mit Standard „aus“; das eigene Klick-Laden bleibt Rückfall. Das wird dann eigener ADR.

## Folgen und Tests
- Updates: `dc_handbook_update_10001` (Textformat, Editor, Rechte), `dc_community_update_10004` (Block).
- Kernel-Tests dc_handbook (10): Medienadressen inkl. böser Hosts, Standard „unveröffentlicht“, Rechte, Platzhalter statt Einbettung, Neuprüfung, Prüfwarteschlange, Liste und Themenfilter, Block für Gäste und Mitglieder, Textformat entfernt Bild, Frame, Skript, Ereignisattribute und Stile, Editor-Konfiguration gültig. Alle sieben Testgruppen grün.
- Im Browser angesehen: die rechte Spalte als Gast. **Nicht angesehen:** Handbuch-Seiten, Editor mit Vollbild, Klick-Laden von Bild und Video (JavaScript nicht im Browser ausgeführt), Ansicht als angemeldetes Mitglied.
