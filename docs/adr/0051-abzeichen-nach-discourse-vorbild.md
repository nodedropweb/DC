# ADR-0051: Abzeichen nach Discourse-Vorbild, drupal.org-Angaben und Mini-Profil

Status: akzeptiert (Dev) · Datum: 2026-12-19 · ersetzt ADR-0047

## Kontext
ADR-0047 berechnete sechs Erfolge mit drei Stufen und speicherte nichts. Gewünscht ist das Abzeichen-System von Discourse („Understanding and Using Badges“): Gold, Silber und Bronze, Gruppen, Übersichtsseite, Verwaltung durch die Administration, eigene Bilder je Abzeichen und mindestens die Abzeichen der Discourse-Liste, angepasst an die Drupal-Community. Außerdem sollen Mitglieder ihr drupal.org-Profil und ihre Projekte angeben können und andere sollen Abzeichen schnell sehen (Mini-Profil am Autorennamen).

## Entscheidung
**Abzeichen**
- 37 Abzeichen in fünf Gruppen (Erste Schritte, Community, Schreiben, Stufen, Drupal-Beitrag). Katalog und Grafiken stammen aus einer Quelle (`BadgeCatalog`, `badges/art/*.svg`). Jedes Abzeichen hat eine eigene gezeichnete Grafik in den Farben der Gruppe. Die Drupal-Marke wird nicht verwendet, bis der Verein die Nutzung freigibt (ADR-0044).
- Die Discourse-Abzeichen sind übertragen: Autobiograf, Bearbeiter, Willkommen, Dankeschön, Gelöst!, Geschätzt, Berater, Kluges Köpfchen, Anlaufstelle für Lösungen, Geben und nehmen, Empathisch, Respektiert, Bewundert, Jubiläum, Schöne/Gute/Großartige Antwort und Thema, Anwärter/Mitglied/Stammgast/Anführer sowie die Drupal-Entsprechungen Contributor, Modulautor, Themeautor, Übersetzer, Usergroup-Organisator und Tester. **Nicht übernommen**, weil es die Funktion hier nicht gibt oder sie Verhaltensdaten erfordern würde: Erste Antwort per E-Mail, Erste Onebox/Zitat/Emoji/Reaktion/Verbreitung, Richtlinien gelesen, Wiki-Editor, Leser, Tutorials, Einladungen (Werber, Aktivist, Verfechter), Stimmen auf Themen (Tagträumer, Brainstormer, Innovator, Visionär), Besuchsserien (Enthusiast, Begeisterter Anhänger, Verehrer: würde Besuchstage je Konto speichern), Linkklicks (Beliebter/Berühmter Link), Out of Love und ähnliche Like-Tageszähler.
- **Vergabe:** `rule` (aus Kennzahlen berechnet, alle Bedingungen müssen stimmen), `event` (Bearbeiter) oder `manual` (Moderation). Geprüft wird nach Ereignissen (Antwort, Frage, Beitrag, Bewertung, Kontoänderung) und nach und nach per Cron (25 Konten je Lauf), damit zeitabhängige Abzeichen ankommen.
- **Gespeichert** wird je Vergabe nur: Konto, Abzeichen, Zeitpunkt, „von der Moderation“ (Tabelle `dc_badge_award`). Die Kennzahlen werden wie bisher bei Bedarf berechnet. Vergaben gehören zu den Kontodaten: sie stehen in der Datenauskunft und verschwinden mit dem Konto.
- **Verwaltung** unter Konfiguration > Personen > Abzeichen (Recht „Abzeichen verwalten“): aktiv/inaktiv, Name, Beschreibung, **eigenes Bild** (PNG, JPG, WebP, höchstens 512 KB, **kein SVG** wegen Skripten). Der Rahmen in Gold, Silber oder Bronze kommt vom Theme und rahmt das Bild rund ein. Ohne Upload gilt die mitgelieferte Grafik. Eigene Texte und Bilder liegen in der Konfiguration `dc_community.badges`.
- **Sichtbarkeit:** Übersicht `/abzeichen` und Seite je Abzeichen sind öffentlich und zeigen nur Zahlen („so oft vergeben“), keine Namen. Das eigene Datum und den Fortschritt sieht nur man selbst. Wer wen bewertet hat, wird nirgends gezeigt. Mitglieder können einzelne Abzeichen in Profil und Karte ausblenden; die Auswahl liegt in `users_data` und gehört zur Auskunft.

**drupal.org und Projekte (freiwillig)**
- Unter „Drupal.org und Abzeichen“ im eigenen Konto: Benutzername auf drupal.org und bis zu 20 Projekte (Adresse `https://www.drupal.org/project/<name>`, Art, Rolle Maintainer/Mitwirkende). Es werden nur öffentliche Namen und Adressen gespeichert; drupal.org wird **nicht** abgefragt.
- Die Angaben sind zunächst nur Behauptungen. Projekte gelten erst, wenn die Moderation sie bestätigt (Warteschlange „Projekte bestätigen“, Recht „Abzeichen verleihen“). Mit der Bestätigung gibt es automatisch Contributor, bei Maintainer eines Moduls Modulautor, eines Themes Themeautor.
- Links gehen mit `rel="me noopener noreferrer"`; nur drupal.org-Adressen werden angenommen (https, keine Benutzerangaben in der Adresse, nur `/project/<name>`). Weil drupal.org gerade umgestellt wird, gelten auch Adressen von `classic.drupal.org`; sie bleiben, wie angegeben. Dasselbe Projekt kann nur einmal eingetragen werden, egal unter welcher Adresse.
- Eine automatische Prüfung über die drupal.org-Schnittstelle ist **nicht** gebaut. Sie würde nach dem Klick des Mitglieds den öffentlichen Namen an drupal.org senden und braucht einen eigenen ADR.

**Mini-Profil**
- Jeder Benutzername (Antworten, Beiträge) trägt die Adresse seiner Karte. Ein kleines Skript lädt sie erst beim Überfahren (350 ms), bei Tastaturfokus oder auf Touch-Geräten beim ersten Tippen; Esc schließt. Die Karte zeigt Name, Rolle, Reputation, Antworten, Lösungen, bis zu fünf Abzeichen (Gold zuerst, ohne ausgeblendete), den drupal.org-Link und das Beitrittsjahr, also nur, was auch im öffentlichen Profil steht, nie die E-Mail-Adresse. Nur mit dem Recht „Benutzerprofile ansehen“; gesperrte Konten liefern 404.

## Bewusst nicht gemacht
- Keine Benachrichtigung bei neuem Abzeichen, kein Titel neben dem Namen.
- Kein automatischer Entzug, wenn ein Projekt später entfernt wird; die Moderation kann entziehen.
- Keine Besuchsserien und keine Linkklicks (siehe oben).

## Folgen und Tests
- Updates `dc_community_update_10002` und `10003` legen die Tabellen an; die Konten werden danach per Cron ausgewertet.
- Kernel-Tests: Katalog und Grafiken vollständig, Vergabe einmalig und ohne Doppelungen, Moderation, Auskunft, Löschung, Deaktivieren und Umbenennen, eigenes Bild, Seiten für Gäste, Adressprüfung, Bestätigung, Ausblenden, Karte nur mit öffentlichen Daten, Link nur mit Recht; dc_community insgesamt 41 Tests grün.
- Im Browser angesehen: die Übersicht (Dunkel, Gast). **Nicht angesehen:** die Verwaltung, das Formular, die Karte beim Überfahren und das Profil mit Medaillen (Anmeldung über den Lese-Proxy nicht möglich; per curl als Admin laufen diese Seiten ohne Fehler und die Karte liefert ihr HTML). Hell, Handy und Tastatur ungeprüft.

## Nachtrag (2026-12-19)
- **Projekte bearbeiten:** Mitglieder ändern Art und Rolle ihrer Projekte oder entfernen sie (Änderung setzt die Bestätigung zurück). Die Moderation sieht alle Projekte (Offene zuerst) mit Filter, bearbeitet und entfernt sie unter `/admin/config/people/badges/projects`. Adressen von `classic.drupal.org/project/…` gelten wie die von `www.drupal.org`.
- **Übersetzer-Profil:** Mitglieder tragen eine Adresse `https://localize.drupal.org/user/<Nummer>` ein (höchstens eine). Die Moderation prüft, dass das Profil dem Mitglied gehört, trägt die am öffentlichen Profil gesehene Zahl freigegebener Übersetzungen ein und bestätigt. Daraus: „Übersetzer“ ab 1, „Übersetzer (Silber)“ ab 1 000, „Übersetzer (Gold)“ ab 10 000. Es wird nichts automatisch abgerufen. Die Zahl steht in der neuen Spalte `amount` (`dc_community_update_10005`).
- Kernel-Test für Adressprüfung, Einmaligkeit, keine Umwidmung durch das Mitglied, Stufen und Filter; dc_community jetzt 44 Tests grün.

## Nachtrag 2026-12-20: Farben von Drupal Deutschland
Die Grafiken folgen dem neuen Erscheinungsbild ([Artikel auf drupal.de](https://www.drupal.de/warum-drupal-deutschland-ein-neues-erscheinungsbild-bekommen-hat)): Navy `#12285F`, Rot `#F46351`, Gelb `#FFC423` und ein dreiteiliger Ring. Das Logo selbst wird nicht verwendet. Die Fläche zeigt die Gruppe, der äußere Rand weiterhin Bronze, Silber, Gold. `scripts/generate-badges.py` zeichnet alle Dateien neu und behält die Symbole.
Vor dem Livegang mit dem Drupal e.V. klären, ob diese Anlehnung in Ordnung ist.
