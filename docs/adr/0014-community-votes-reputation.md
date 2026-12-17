# ADR-0014: Community-Dynamik mit Voting API (Votes, akzeptierte Antworten, Reputation)

Status: angenommen · Datum: 2026-12-17

## Kontext
Schritt 4: Stack-Overflow-/Discourse-Dynamik im Drupal-Theme (ADR-0008). Wunsch des Besitzers: möglichst **Voting API** und Module, die darauf aufbauen.

## Modulbewertung (`scripts/check-module.sh`, `composer show`)
| Modul | Befund | Entscheidung |
|---|---|---|
| `votingapi` 4.0.x | Core ^10.3 \|\| ^11, Security-Coverage, ~480 Sites (3.x/8.x: >8.500), zuletzt geändert 2026-11 | **verwendet** (4.0.0-alpha1) |
| `votingapi_widgets` | D11, gepflegt | später für das Frontend prüfen (Widgets/Theming) |
| `rate`, `like_and_dislike`, `fivestar`, `rating_scorer` | D11-fähig, aber Like-/Sterne-Semantik bzw. kaum Nutzung | nicht nötig |
| `bestreply` | Core nur ^8–^10, kaum Nutzung | **abgelehnt** (kein D11) |
| `answers` | nur D7-Stand nutzbar | **abgelehnt** |
| `userpoints`, `points` | Core ^9 bzw. ^9–^10 | **abgelehnt** (kein D11) |

Es gibt kein D11-taugliches Modul für „akzeptierte Antwort“ und Reputation → schlankes eigenes Modul `dc_community` *auf* Voting API.

## Entscheidung
- **Votes:** Voting-API-Typ `dc_updown` (+1/−1) auf Kommentaren (= Antworten). Ein Votum je Nutzer (neues ersetzt altes, Rücknahme möglich); anonym und Selbstbewertung abgelehnt.
- **Akzeptierte Antwort:** Node-Basisfeld `dc_accepted_comment`; nur der Fragesteller, nur Antworten der eigenen Frage.
- **Reputation:** wird bei Bedarf berechnet, **nicht gespeichert** (+10 je Upvote, −2 je Downvote, +15 je akzeptierter Antwort, nie < 0; Selbst-Votes/Selbst-Akzeptierung zählen nicht). Regeln in `ReputationCalculator` (Unit-getestet).

## Privacy by Design
- Die Voting API legt je Vote standardmäßig einen **SHA-256-Hash der IP-Adresse** ab (`vote_source`). Das wird für `dc_updown` per Hook auf den konstanten Wert `dc` überschrieben (Kernel-Test belegt, durch Mutation geprüft).
- Pro Vote bleibt die Zuordnung `user_id` ↔ Antwort gespeichert (nötig gegen Mehrfachabstimmung); sie wird **nicht angezeigt** – öffentlich nur Summen. Beim Löschen des Kontos müssen die Votes des Nutzers entfernt werden (Löschkonzept, Schritt 5).
- Reputation ist abgeleitet, kein zusätzlicher Datenbestand. Öffentliche Sichtbarkeit am Profil ist eine Frontend-Entscheidung (Schritt 4, nächster Teil); Standardannahme: nur die Summe, nicht die Einzelvotes.

## Offen
- Die beiden Datenschutzfragen (Votes je Nutzer vs. nur aggregiert; Reputation öffentlich) wurden nicht explizit beantwortet; obige Defaults gelten und sind änderbar.
- `votingapi` 4.0.0 ist erst **alpha** → vor Produktivstart Stand prüfen.
- Frontend (SDC-Theme, Ansichten, Vote-Buttons, Berechtigungen) folgt.
