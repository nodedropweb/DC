# ADR-0047: Erfolge mit drei Stufen (Bronze, Silber, Gold)

Status: ersetzt durch ADR-0051 · Datum: 2026-12-19

## Kontext
Bisher gab es fünf einfache Badges ohne Stufen und ohne Übersicht. Gewünscht sind Erfolge wie bei Discourse: Stufen, eine Übersichtsseite und sichtbarer Fortschritt. Datenschutz bleibt Pflicht (ADR-0014): keine Einzelvotes sichtbar, kein zusätzlicher Datenbestand über Personen.

## Entscheidung
- **Berechnet statt gespeichert.** Aus den Kennzahlen eines Nutzers ergibt sich jederzeit die Stufe. Es gibt keine Tabelle, wer wann was bekommen hat; Löschen von Beiträgen oder Votes wirkt sofort, und Nutzerdaten-Export und -Löschung bleiben unverändert.
- **Sechs Erfolge, je drei Stufen** (Schwellen stehen nur in `BadgeCalculator::catalog()`):

| Erfolg | Kennzahl | Bronze | Silber | Gold |
|---|---|---|---|---|
| Antwortgeber | Antworten geschrieben | 1 | 25 | 100 |
| Problemlöser | akzeptierte Antworten | 1 | 10 | 50 |
| Hilfsbereit | erhaltene Upvotes | 10 | 100 | 500 |
| Angesehen | Reputation | 100 | 1000 | 5000 |
| Fragesteller | Fragen gestellt | 1 | 10 | 50 |
| Treue | Tage Mitglied | 30 | 365 | 1095 |

- **Profil:** Die Reputationskarte zeigt je Erfolg die höchste erreichte Stufe (Farbkante Bronze, Silber, Gold) und verlinkt auf die Übersicht.
- **Übersicht `/erfolge`** (Menü „Erfolge"): alle Erfolge mit Medaillen; angemeldet zusätzlich eine Fortschrittsanzeige zur nächsten Stufe. Abgemeldet sichtbar ohne persönliche Daten. Die Seite ist je Nutzer zwischengespeichert, höchstens eine Stunde.
- Zusätzliche Kennzahlen in `Reputation::stats()`: `questions`, `days`. Das Profil wird höchstens 24 Stunden zwischengespeichert, damit „Treue“ weiterläuft.

## Bewusst nicht gemacht
- Keine Rangliste und keine Angabe „x % der Mitglieder haben das“: das wäre ein Vergleich zwischen Personen und braucht Auswertungen über alle Konten.
- Keine Benachrichtigung bei neuer Stufe (bräuchte gespeicherten Stand je Nutzer). Kann später als eigener ADR kommen, wenn das Team es will.
- Keine von Moderatoren vergebenen Erfolge (bräuchten gespeicherte Zuordnung).

## Folgen und Tests
- Ersetzt die fünf alten Badges (`first_answer`, `problem_solver`, `helpful`, `respected`, `expert`).
- Unit-Tests für Schwellen, Stufen, Beschreibung und Fortschritt; Kernel-Test für das Profil angepasst. dc_community: 27 Tests grün.
- Im Browser nur abgemeldet angesehen (Übersicht). Nicht angesehen: Fortschritt und erreichte Stufen im angemeldeten Zustand, Profilkarte, Hell-Modus, Handy.
