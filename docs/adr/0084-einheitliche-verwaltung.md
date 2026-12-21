# ADR-0084: Einheitlicher Einstieg in die Verwaltung

Status: akzeptiert (Dev) · Datum: 2026-12-21

## Kontext
Die Werkzeuge der Redaktion und Moderation lagen verstreut: Abzeichen unter „Konfiguration → Benutzer“, Medien unter „Inhalt“, Bildstile unter „Konfiguration → Medien“, Textformate, Einwilligung, Suche und Versand an weiteren Stellen. Wer das Drupal Center verwaltet, musste die Orte kennen.

## Entscheidung
- **Ein Einstieg:** Das Modul `dc_admin` legt unter „Verwaltung“ den Bereich **Drupal Center** (`/admin/dc`) an. Er erscheint in der neuen Navigation von Drupal 11.5 und als Übersichtsseite mit Karten (die Seiten nutzen den Controller `systemAdminMenuBlockPage` des Kerns, kein eigener Code).
- **Fünf Bereiche, nach Aufgaben geordnet:** Community (Mitglieder, Abzeichen, Rechte, Antworten), Inhalte (Fragen, Neuigkeiten, Handbuch, FAQ, Veranstaltungen, Infoseiten, Kategorien, Menüs), Medien (Medien, Bildstile, Lightbox, Objektspeicher, Dateisystem), Darstellung und Hilfe (Theme, Textformate, Rundgänge, Blöcke, Übersetzungen), System und Datenschutz (Einwilligung, Suche, E-Mail, Benachrichtigungen, Warteschlangen, Spamschutz, OIDC, Seite, Leistung, Protokoll, Status).
- **Nur Verweise:** Die Seiten bleiben die des Kerns und der Module; `dc_admin` ordnet sie, es ersetzt keine. Gefilterte Listen (zum Beispiel „Fragen“) sind Verweise auf `/admin/content?type=…`. Bestehende Menüpunkte (Abzeichen unter „Benutzer“) bleiben, damit niemand etwas verliert.
- **Rechte:** Wie bisher; jede Seite prüft ihr eigenes Recht. Die Bereichsseiten verlangen nur „Verwaltungsseiten aufrufen“ und zeigen jedem nur, was er darf.
- **Rundgänge:** Eine eigene Tour auf `/admin/dc` (ADR-0083). Die Tour-Fenster sind im Aussehen angepasst: auf der öffentlichen Seite mit den Tokens von `dc_theme` (Palette, Hell/Dunkel), in der Verwaltung mit den Variablen des Admin-Themes (`--admin-color-*`, `css/admin.css` in `dc_tours`, angehängt über `page_attachments`).

## Folgen und offene Punkte
- **Pflege:** Kommt ein Werkzeug dazu, gehört ein Eintrag in `dc_admin.links.menu.yml`. Der Unit-Test prüft Titel, Beschreibung, genau ein Ziel, vorhandene Elternpunkte, fünf Bereiche und Routen der eigenen Bereichsseiten; ob die Routen anderer Module existieren, prüft er nicht (nur im vollen Stack, dort von Hand geprüft: alle 38 Ziele erreichbar).
- **Optionale Module:** Verweise auf Module, die fehlen, blendet Drupal aus; sie verursachen keinen Fehler.
- **Abhängigkeiten:** `dc_admin` braucht `dc_community`, `dc_media` und `tour`.
- **Nicht getestet:** Ansicht mit anderen Rollen als Konto 1 (zum Beispiel `moderator`, `news_editor`) und die Navigation auf Handys.
