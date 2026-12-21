# ADR-0079: Alte Datenbank von drupalcenter.de übernehmen

Status: vorgeschlagen · Datum: 2026-12-20

## Kontext
[ADR-0027](0027-altbestand-archiv-import.md) ging davon aus, dass es keinen Zugriff auf die Datenbank von drupalcenter.de gibt, und sah nur einen Archiv-Import aus öffentlichen Seiten ohne Nutzer vor. Inzwischen ist das Ziel klarer: Der Relaunch hat nur Sinn, wenn die vorhandenen Beiträge und Links weitestgehend erhalten bleiben und darauf aufgebaut werden kann. Das geht am besten aus der Datenbank selbst.

## Entscheidung (Vorschlag)
1. Die alte Datenbank wird in die neue Version überführt (Migrate API): Forenthemen, Antworten, Handbuchseiten und ihre Zuordnung zu Kategorien.
2. Alte Adressen (`/node/NNNNN` und Aliasse) führen per 301-Weiterleitung zum übernommenen Inhalt.
3. Ohne Zugriff auf die Datenbank bleibt ADR-0027 der Rückfallweg.

## Vor der Annahme zu klären
- **Stand 2026-12-21:** Die Anfrage bei Björn Voss ist gestellt, eine Antwort steht aus. Bis dahin bleibt ADR-0027 der Weg.
- **Zugriff und Erlaubnis:** Zustimmung der bisherigen Betreiber und ein Abzug der Datenbank samt Dateien.
- **Benutzerkonten:** Ob Konten übernommen werden und auf welcher Rechtsgrundlage (DSGVO: Information der Betroffenen, Widerspruch, Löschwünsche). Vorschlag bis dahin: keine Passwörter übernehmen, ruhende Konten nicht übernehmen.
- **Datensparsamkeit:** IP-Adressen, Zugriffsprotokolle, private Nachrichten und Sitzungen werden nicht übernommen.
- **Umgang mit dem Abzug:** Verschlüsselt ablegen, nie ins Repository, nach der Übernahme löschen.
- **Probelauf:** Übernahme in eine Testumgebung mit Stichproben und Prüfung der Weiterleitungen.

## Folgen
- Verarbeitungsverzeichnis, Datenschutzerklärung und Löschkonzept müssen vor der Übernahme ergänzt werden.
- Wird dieser ADR angenommen, ersetzt er ADR-0027 und die Zeile „Migration“ in ADR-0008.
