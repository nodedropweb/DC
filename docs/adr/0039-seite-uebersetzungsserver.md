# ADR-0039: Seite zum Übersetzungsserver statt bloßem Link

Status: akzeptiert (Dev) · Datum: 2026-12-19

## Kontext
Das Original verweist nur mit einem Link auf localize.drupal.org. Wer nicht weiß, was das ist, klickt ungern, und wer klickt, landet auf einer englischen Plattform ohne Einstieg. Drupal Center soll erklären, was der Übersetzungsserver ist und wie man mitmacht.

## Entscheidung
Eine redaktionelle Seite `/uebersetzen` („Übersetzen“) im Modul `dc_pages` (ADR-0034, Seitenart `static_page`, Format `page_html`):

- **Inhalt:** was der Server ist, wie Übersetzungen auf Seiten gelangen (.po-Dateien, Modul „Interface Translation“), für wen übersetzt wird, die fünf Schritte zum Mitmachen, die wichtigsten Stilregeln (Sie-Anrede in der Oberfläche, kurze Sätze, Platzhalter unverändert), die vier Rollen des Teams, am Ende klar abgesetzt die Links. Grundlage sind die Richtlinien des deutschen Teams auf localize.drupal.de (Stand 19.12.2026).
- **Keine Chatkanäle.** DrupalChat und IRC des Teams sind laut Redaktion nicht mehr erreichbar und stehen deshalb nicht auf der Seite; Rückfragen laufen über die Issue-Queue des Projekts „de“.
- **Nur belegte Angaben.** Der Inhalt stammt von den Seiten des Übersetzungsservers und des deutschen Teams (Stand 18.12.2026, mit Datum im Text). Nichts Erfundenes, keine Platzhalter, damit die Seite nicht als offener Punkt gilt.
- **Externe Links** nur zu `localize.drupal.org` und `localize.drupal.de` (Seite des deutschen Teams), im Abschnitt „Direkt loslegen“ mit Hinweis, dass man Drupal Center verlässt. Ein Test lässt außer `/fragen` keine anderen Ziele zu.
- **Auffindbar:** Hauptnavigation („Übersetzen“, Gewicht 70), Fußzeile (Gewicht 5, nach „Über Drupal Center“) und Verweis auf der Infoseite.
- **Bestehende Seiten:** `dc_pages_update_10001` legt nur diese Seite an (`dc_pages_seed(['uebersetzen'])`). Bewusst gelöschte oder redigierte Seiten bleiben unberührt.

## Folgen
- Zahlen (mehr als 600 Mitwirkende, rund 20.000 Vorschläge) und Kanäle können veralten; die Seite nennt ihren Stand, die Redaktion pflegt sie.
- Wer mitübersetzt, braucht ein Konto bei drupal.org-Diensten. Drupal Center speichert dazu nichts und gibt nichts weiter.
- Die Seite fasst Regeln des Teams zusammen und verweist für den Wortlaut auf dessen Seite; ändert das Team seine Regeln, pflegt die Redaktion die Zusammenfassung.
- Test: 11 Tests, 196 Assertions grün (u. a. Links, Update wiederholbar, gelöschte Seiten bleiben gelöscht).
