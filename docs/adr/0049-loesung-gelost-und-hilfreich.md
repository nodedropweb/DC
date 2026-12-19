# ADR-0049: Lösung, „gelöst“ und „hilfreich“ mit Moderation

Status: akzeptiert (Dev) · Datum: 2026-12-19

## Kontext
Der Fragesteller konnte eine Antwort akzeptieren, sonst nichts. Es fehlten: die Moderation (die Lösung setzen oder zurücknehmen, wenn der Fragesteller nicht mehr antwortet), ein „gelöst“ für Fragen, die sich ohne passende Antwort erledigt haben, und ein Hinweis auf Antworten, die hilfreich, aber nicht die Lösung sind. Das Flag-Modul wurde nicht genommen: Es speichert, wer markiert hat, und passt nicht zu „nur Summen und Zustände, keine Einzelentscheidungen“ (ADR-0014).

## Entscheidung
- **Lösung:** Fragesteller (mit dem Recht „Antworten auf eigene Fragen akzeptieren“) oder Moderation (neues Recht „Antworten aller Fragen als Lösung markieren und Fragen als gelöst markieren“) dürfen eine Antwort akzeptieren und die Akzeptierung aufheben. Die eigene Antwort kann man in der Oberfläche nicht markieren.
- **Gelöst ohne Antwort:** neues Feld `dc_solved` an der Frage. Gelöst heißt: akzeptierte Antwort **oder** von Hand markiert. Fragesteller und Moderation setzen und löschen es über einen Knopf über der Frage („Als gelöst markieren“, „Wieder öffnen“). Hat die Frage eine akzeptierte Antwort, entfällt der Knopf; wieder geöffnet wird dann durch Aufheben der Akzeptierung.
- **Hilfreich:** neues Feld `dc_helpful` an der Antwort. Setzen dürfen Fragesteller auf der eigenen Frage und die Moderation (Recht „Antworten als hilfreich markieren“), nie auf der eigenen Antwort. Hilfreiche Antworten tragen ein Etikett „★ Hilfreich“ und stehen in der Sortierung nach der Lösung und vor den Bewertungen. Die Lösung hat das Etikett „✔ Lösung“.
- **Gespeichert wird nur der Zustand**, nicht wer markiert hat.
- **Zählung und Filter:** Die Zahl „gelöst“ im Kopfbereich und der Filter „gelöst“ in der Themenliste zählen beide Wege.
- **Rolle „Moderation“** (`moderator`): wird angelegt, wenn es sie noch nicht gibt, mit genau den zwei neuen Rechten. Weitere Rechte (zum Beispiel Kommentare verwalten) vergibt die Administration.
- Die Routen für Akzeptieren, Hilfreich und Gelöst sind POST mit CSRF-Prüfung; die Zugriffsprüfung steht im Dienst `AcceptedAnswer`, nicht nur im Routenrecht.

## Bewusst nicht gemacht
- „Hilfreich“ bringt keine Reputation und keinen Erfolg: Eine von Einzelnen vergebene Markierung soll nicht als Währung dienen. Kann das Team später ändern.
- Keine Benachrichtigung an die Antwortenden.

## Folgen und Tests
- Update `dc_community_update_10001` legt die Felder und die Rolle an (`drush updatedb`).
- 6 neue Kernel-Tests (Rolle, Moderation akzeptiert, gelöst ohne Antwort, Regeln für „hilfreich“, kein Markierer gespeichert); dc_community insgesamt 33 Tests grün.
- Im Browser nicht angesehen: die Knöpfe (nur angemeldet sichtbar) und die Etiketten; geprüft ist nur das Rendern der Seiten ohne Fehler.
