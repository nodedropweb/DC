# ADR-0078: Das Handbuch als Buch

Status: akzeptiert (Dev) · Datum: 2026-12-20

## Kontext
Einzelne Kacheln lassen sich nicht von vorne nach hinten lesen. `prev_next` unterstützt Drupal 12 noch nicht.

## Entscheidung
- Das Modul `drupal/book` (3.x, Drupal 11.2 und 12) gliedert die Handbuch-Beiträge: Startseite, sechs Teile (Teil 6: Drupal 12), Seiten.
- `/handbuch` zeigt das Inhaltsverzeichnis; nicht eingeordnete Beiträge stehen darunter. Der Themenfilter zeigt weiter Kacheln.
- Unter jedem Beitrag: Zurück, Inhalt, Weiter. Dazu eine Druckansicht für alle.
- Die Moderation ordnet neue Beiträge ein. Mitglieder reichen wie bisher ein.

## Folgen
- Bestehende Systeme: `dc_handbook_update_10004` schaltet das Modul ein und gliedert die Startbeiträge. Schon eingeordnete bleiben.
