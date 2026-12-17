# ADR-0019: Forum – Kategorien, Fragen, Antworten, Themenliste

Status: akzeptiert · Datum: 2026-12-17

## Kontext
Votes, Reputation und Theme (ADR-0014/0015/0018) brauchten echte Inhalte: Fragen stellen, beantworten, filtern.

## Entscheidung
- **Modul `dc_forum`** liefert per Config: Vokabular `categories` (6 Startkategorien), Inhaltstyp `question`, Kommentartyp `answer` (Feld `comments`), Textformat `forum_html` und Anzeigen. Der Install-Hook legt Kategorien an, vergibt Rechte (angemeldet: fragen, antworten, voten, akzeptieren; anonym: nur lesen) und setzt `/fragen` als Startseite.
- **Themenliste** (`/fragen`, `/kategorie/{term}`): eigene DB-Abfrage (`Topics`) mit `node_access`-Tag, Filter *Neu · Unbeantwortet · Gelöst · Top*, 20 pro Seite; Antwortzahl aus `comment_entity_statistics`. **Keine Aufrufzähler** (Datensparsamkeit).
- **Kategorienfarbe** `((tid-1)%6)+1`, **Avatare** als Initialen (Farbton = uid % 12), kein Gravatar.
- **Dunkel ist Standard** (Wunsch des Besitzers), hell über `data-theme="light"`. Umschalter nur per `localStorage`, **kein Cookie**.
- **Theme liefert eigene Block-Konfiguration** (Hinweise, Seitentitel, Reiter), damit Drupal keine Standardblöcke einstreut; das Theme braucht dafür das Modul `block`.
- **Lehre (Cache):** `BubbleableMetadata::applyTo()` ersetzt `#cache`. Cache-Kontext `user` und Tags müssen *vor* `applyTo()` ergänzt werden; sonst bekamen alle Nutzer die Vote-Buttons des ersten Betrachters. Abgesichert durch `testRenderedAnswerDeclaresUserCacheContext`. Der Browser-Durchlauf fand diesen Fehler, die Kernel-Tests zuvor nicht.

- **Antwortreihenfolge:** akzeptierte Antwort zuerst, dann nach Bewertung (absteigend), dann ältere vor neueren (`node_view_alter` in `dc_community`, Cache-Tags der Votes am Knoten).
- **Reiter** (Ansehen/Bearbeiten) als Reiterleiste über `templates/navigation/menu-local-tasks.html.twig`.

## Folgen
- Browser-Durchlauf (SQLite-Wegwerfseite, Playwright) grün: fragen, antworten, voten, akzeptieren, Listen, Profil (Reputation 25, Badges).
- Offen: Tags, WYSIWYG, Barrierefreiheitstest, Docker-Lauf.
