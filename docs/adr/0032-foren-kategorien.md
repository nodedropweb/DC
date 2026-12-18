# ADR-0032: Foren-Kategorien als Baum, Abgleich mit drupalcenter.de

Status: akzeptiert (Dev), Feinschliff offen · Datum: 2026-12-18

## Kontext
DC hatte sechs flache Kategorien, das Forum auf drupalcenter.de hat 15 Foren in mehreren Ebenen (Stand der öffentlichen Forenübersicht `/forum`, eine Seite, kein Abruf der Inhalte). Ohne diese Struktur lassen sich Beiträge aus dem Bestand später nicht sinnvoll zuordnen (siehe ADR-0027), und Nutzer finden die gewohnten Themenräume nicht wieder.

## Entscheidung
- **Hierarchie im vorhandenen Vokabular `categories`** (Taxonomie-Feld `parent`), keine neue Struktur. Das Fragenfeld `field_category` bleibt unverändert; eine Frage gehört zu genau einer Kategorie.
- **Startstruktur** in `dc_forum/data/categories.yml` (reihenfolgetreu, mit kurzer Beschreibung):
  Anfängerfragen · Allgemeine Fragen · **Module** (Views, Modul-Entwicklung, Modulsuche) · Themes & Theming · Übersetzungen · Tipps & Tricks · Events & Usergroups · Off Topic · **Community** (Marketing, Diskussionen rund ums Drupalcenter). Das sind 14 Kategorien, davon 5 untergeordnet.
- **Übergeordnete Kategorien** zeigen die Fragen ihrer Unterkategorien mit, ebenso die Anzahl in der Seitenleiste. Eine Unterkategorie zeigt nur sich selbst.
- **Beschreibung** der Kategorie steht auf der Kategorieseite, ausgegeben als reiner Text (kein HTML aus Redaktionseingaben).
- **Seitenleiste** (`category-nav`): Unterkategorien eingerückt, mobil als Chips in der Leiste.
- **Anlegen und Update:** `dc_forum_sync_categories()` läuft bei Installation und im Update `dc_forum_update_10001`. Vorhandene Kategorien werden am Namen erkannt und **behalten ihre ID**, die zugeordneten Fragen bleiben also erhalten. Das Update ordnet sie in den Baum ein und legt fehlende neu an. Beschreibungen werden nur bei leerem Feld gesetzt.

## Bewusst anders als im Bestand
- **Drupal Jobs** ist im Bestand ein eigener Bereich mit eigener Adresse (`/drupal-jobs`), kein Unterforum. Wir bilden ihn nicht als Kategorie nach; er gehört zu einem späteren Jobbereich (Lückenliste).
- **„Diskussion zum Benutzerhandbuch“** fehlt, bis es ein Handbuch gibt (Lückenliste, Handbuch/Kochbuch).
- **Events & lokale Usergroups** heißt bei uns kurz „Events & Usergroups“; die Liste der Gruppen selbst steht unter `/usergroups` (ADR-0031).
- **„Fragen, Diskussionen und Anregungen zum Drupalcenter“** ist im Bestand eine Zwischenebene mit nur einem Unterforum. Wir führen nur die eine Kategorie „Diskussionen rund ums Drupalcenter“.
- Die Beschreibungstexte sind eigene Formulierungen, keine Kopie des Bestands. Die Verschachtelung beruht auf den Adressen der Foren, nicht auf sichtbarer Einrückung; sie ist daher mit dem Team zu bestätigen.

## Datenschutz
Es kommen keine neuen personenbezogenen Daten dazu, nur Strukturdaten. Das Verarbeitungsverzeichnis ändert sich nicht.

## Tests
Kernel-Test `ForumKernelTest` (jetzt 23 Tests in `dc_forum`, 515 Assertions, grün): Baumreihenfolge und Tiefe, aggregierte Anzahl ohne Entwürfe, Liste der Oberkategorie mit Unterkategorien, Sync erhält IDs und redaktionelle Beschreibungen und legt beim zweiten Lauf nichts neu an, Beschreibung wird als Text ausgegeben.
Im Dev-Stack: Update lief durch (8 neu angelegt, die sechs alten behielten ihre IDs), alle Kategorieseiten antworten mit 200, die aktive Unterkategorie ist in der Seitenleiste markiert.

## Offen
- Eine Frage kann nur eine Kategorie haben; beim Import aus dem Bestand mit Mehrfachzuordnung ist das zu klären.
- Weiterleitungen alter Forenadressen (`/forum/...`) auf die neuen Kategorien, sobald der Import entschieden ist.
- Farbpunkte: Unterkategorien erhalten die Farbe nach eigener ID, nicht die der Eltern.
- Zugriff nach Kategorie (z. B. nur Moderation) ist nicht vorgesehen.
