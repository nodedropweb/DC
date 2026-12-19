# ADR-0054: Einwilligung für fremde Medien mit Klaro, ohne Better Embed

Status: akzeptiert (Dev) · Datum: 2026-12-19

## Kontext
Handbuch-Beiträge verlinken YouTube-Videos und Bilder fremder Server (ADR-0052). Bisher lädt ein Klick sie, ohne dass die Wahl gemerkt oder widerrufen werden kann. Gewünscht waren die Drupal-Module Klaro (Einwilligungsmanager) und Better Embed.

## Entscheidung
**Klaro (`drupal/klaro` 3.1, Bibliothek über `drupal/klaro_js`) ist eingebaut.**
- Zwei Dienste, beide standardmäßig aus und nicht erforderlich: `youtube` (über youtube-nocookie.com) und `external_images` (Bilder fremder Server). Alle anderen mitgelieferten Dienste sind aus, Vimeo ebenfalls. Nur „Funktional“ (Sitzung) und „Einwilligungs-Verwaltung“ sind nötig.
- Dialogmodus „still“: Es gibt kein Banner. Klaro meldet sich nur, wenn jemand die Datenschutz-Einstellungen öffnet oder bei einem Medium „Immer erlauben“ wählt. Texte, Zwecke und Dienste sind auf Deutsch (`dc_handbook_configure_klaro()`, Update `dc_handbook_update_10002`). Das Recht „use klaro“ haben Gäste und Mitglieder.
- Die Platzhalter im Handbuch nennen ihren Dienst (`data-service`). Weiter gilt: Ohne Einwilligung steht im HTML kein `iframe` und kein fremdes `img`, und es gibt keine Anfrage an Dritte. „Laden“ lädt einmalig. „Immer erlauben“ speichert die Einwilligung für diesen Dienst in Klaro (Cookie, 180 Tage). Bereits Erlaubtes lädt beim nächsten Besuch von selbst. Der Link „Datenschutz-Einstellungen“ erlaubt den Widerruf. Ohne Klaro bleibt das Laden auf Klick der Rückfall.

**Better Embed (`drupal/betterembed`) wird nicht eingebaut.** Der Code zeigt:
- Jeder neue Link wird beim ersten Anzeigen **serverseitig an api.betterembed.com** (acolono) geschickt, ohne Fehlerbehandlung beim Abruf.
- Das Vorschaubild wird **auf unseren Server heruntergeladen** und als Media-Entität mit Datei gespeichert. Das widerspricht dem Ziel, den Server nicht mit Dateien zu füllen, und es macht einen Dritten zur Laufzeit-Abhängigkeit.
- Das Laden erst nach Klick und die Einwilligung leisten Klaro und unser Platzhalter ohnehin.
Wer die Vorschau trotzdem will, kann später einen eigenen Betterembed-Server (`server_url`) betreiben; das wäre ein eigener ADR.

## Folgen und Tests
- Kernel-Tests dc_handbook (12): Klaro-Texte und -Dienste, Standard „aus“, Vimeo aus, Rechte, Wiederholbarkeit, Platzhalter mit Dienstnamen ohne iframe oder img.
- Im Browser geprüft (Dev, Gast, Klaro-JavaScript läuft): kein Dritt-Aufruf und kein iframe ohne Einwilligung. „Immer erlauben“ setzt nur den Dienst der Bilder (YouTube bleibt gesperrt), speichert das Cookie und lädt das Bild. **Nicht geprüft:** echtes Video von YouTube, Darstellung des Klaro-Dialogs, Widerruf im Dialog, Handy.
- Der Link „Datenschutz-Einstellungen“ steht in der Fußzeile jeder Seite (nur wenn Klaro aktiv ist und die Besucherin es nutzen darf) und öffnet den Dialog; im Browser geprüft.
- Offen: Hinweis in der Datenschutzerklärung (Platzhalter bis zur Rechtsprüfung).
