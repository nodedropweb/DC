# ADR-0027: Altbestand drupalcenter.de – Archiv-Import nur aus öffentlichen Seiten

Status: akzeptiert (Grundsatz), Einzelheiten offen · Datum: 2026-12-17

## Kontext
ADR-0008 hatte „Keine Migration, Neustart“ festgelegt. Der Abgleich mit dem Bestand ([docs/abgleich-drupalcenter-de.md](../abgleich-drupalcenter-de.md)) zeigt, dass dabei rund 51.300 Themen und 242.300 Beiträge (Summe der Forenübersicht) samt aller Links verloren gingen.

Neue Randbedingung vom Auftraggeber: **Es gibt keinen Zugriff auf die Datenbank von drupalcenter.de** und keine Möglichkeit, sie herunterzuladen. Alles, was übernommen wird, muss aus den öffentlich sichtbaren Seiten gelesen werden. Nutzerkonten, E-Mail-Adressen, Passwörter, Userpoints, Lesezeichen und nicht öffentliche Inhalte sind nicht erreichbar.

## Entscheidung
1. **Archiv-Import statt keiner Migration:** Themen und Antworten werden aus den öffentlichen Seiten gelesen und als Archiv-Inhalte nach DC übernommen (Titel, Text, Datum, Forum, Status „gelöst“ falls im Titel-Präfix erkennbar).
2. **Keine Nutzer:** Es werden keine Konten, Punkte, Lesezeichen oder Stimmen angelegt. Archiv-Inhalte hängen an einem Sammelkonto „Archiv“, nicht an echten Nutzern. Reputation und Badges starten für alle neu.
3. **Autorennamen:** Namen aus dem Altbestand werden nicht als Konto, nicht verlinkt und nach Voreinstellung nicht übernommen; Archiv-Beiträge tragen nur „Archiv (drupalcenter.de, <Jahr>)“. Eine Übernahme als reiner Text wäre eine eigene Entscheidung mit Datenschutzprüfung.
4. **Links:** Zu jedem Archiv-Inhalt wird die alte URL (`/node/NNNNN`) gespeichert. Daraus entstehen 301-Weiterleitungen, damit alte Links und Suchmaschinen-Treffer erhalten bleiben.
5. **Schreibgeschützt:** Archiv-Themen sind lesbar, aber nicht abstimmbar und nicht kommentierbar (neue Fragen starten als neue Themen).
6. **Abruf höflich und nachvollziehbar:** `robots.txt` verlangt `Crawl-delay: 10`. Der Abruf hält sich daran, nutzt einen eindeutigen User-Agent mit Kontaktadresse des Teams, ist wiederaufnehmbar (Zustand je URL) und läuft nicht gleichzeitig. Es gibt keine Sitemap; die Themen-URLs werden aus den Forenübersichten gesammelt, der RSS-Feed `/node/feed` ergänzt nur die neuesten Einträge.

## Konsequenzen
- **Dauer:** Bei 10 s Abstand dauern allein die ≈ 51.300 Themenseiten etwa 6 Tage, mit Folgeseiten längerer Themen eher 8 bis 10 Tage. Der Lauf ist unterbrechbar und wird in Etappen gestartet.
- **Datenschutz:** Auch öffentlich sichtbare Beiträge enthalten gelegentlich Namen, E-Mail-Adressen oder URLs im Text. Vor dem Import läuft eine Bereinigung (E-Mail-Adressen und Telefonnummern entfernen); das Verarbeitungsverzeichnis und die Datenschutzerklärung bekommen einen Eintrag „Archivbestand“, das Löschkonzept einen Ablauf für Löschwünsche Betroffener („Bitte mein Benutzerkonto löschen“ gibt es im Bestand häufig).
- **Funktionsverlust:** Punktestände und Konten können Nutzer nicht „mitnehmen“. Wer wieder mitmachen will, registriert sich neu (setzt Registrierung und Mailversand voraus, siehe Lückenliste, Punkt 1).
- ADR-0008 bleibt für alles andere gültig; nur die Zeile „Migration“ wird durch diesen ADR ersetzt.

## Offen (vor dem Abruf zu klären)
- **Erlaubnis:** Zustimmung des Drupalcenter-Teams (Betreiber) und Prüfung der Nutzungsbedingungen bzw. der Lizenz der Beiträge, bevor ein Massenabruf läuft.
- **Technik des Imports:** Parser für die Drupal-7-Markup des Bestands, Zielstruktur (Inhaltstyp `question` mit Antworten oder eigener Typ `archive_question`), Abbildung der Forenhierarchie auf die DC-Kategorien.
- **Anhänge und Bilder:** Ob Dateianhänge übernommen werden (Größe, Rechte) oder nur Verweise.
- **Autorennamen als Text:** Nur nach Datenschutzprüfung (siehe Entscheidung 3).

## Nachtrag 2026-12-20
[ADR-0079](0079-alte-datenbank-uebernehmen.md) schlägt vor, die alte Datenbank zu übernehmen. Solange er nicht angenommen ist und kein Zugriff besteht, gilt dieser ADR weiter.
