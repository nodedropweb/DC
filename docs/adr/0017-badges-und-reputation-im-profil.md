# ADR-0017: Badges und Reputationsanzeige im Profil

Status: akzeptiert · Datum: 2026-12-17

## Kontext
Wer Fragen beantwortet, soll belohnt werden: Reputation steigt (ADR-0014) und Badges sind im Profil sichtbar.

## Entscheidung
- **Reputation öffentlich im Profil** (Entscheidung des Besitzers), als SDC-Komponente `reputation-card`: Punkte, Anzahl Antworten/akzeptiert, Badges.
- **Badges werden berechnet, nicht gespeichert** (`BadgeCalculator`, reine Regeln, Unit-getestet) – wie die Reputation; Schwellen an einer Stelle:
  | Badge | Bedingung |
  |---|---|
  | Erste Antwort | ≥ 1 veröffentlichte Antwort |
  | Problemlöser | ≥ 1 akzeptierte Antwort |
  | Hilfsbereit | ≥ 10 erhaltene Upvotes |
  | Angesehen | Reputation ≥ 100 |
  | Experte | ≥ 10 akzeptierte Antworten |
- Kennzahlen kommen aus `Reputation::stats()`; Selbst-Votes und Selbst-Akzeptierung zählen nicht. Reputation und Badges steigen dadurch sofort, wenn Antworten bewertet/akzeptiert werden (Kernel-Test).

## Privacy
- Öffentlich sind nur Summen und Badges, keine Einzelvotes und keine Information, *wer* abgestimmt hat.
- Kein zusätzlicher Datenbestand; mit dem Konto verschwinden auch Reputation und Badges.

## Offen
- Benachrichtigung „Badge verdient“ per Matrix (Opt-in, ADR-0012) wäre ein naheliegender Folgeschritt.
- Schwellen/Belohnungsmechanik mit der Community abstimmen; weitere Badges (z. B. für FAQ-Beiträge) möglich.
