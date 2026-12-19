# ADR-0067: Mitglieder löschen ihr Konto selbst

Status: akzeptiert · Datum: 2026-12-19

## Kontext
Auf dem alten drupalcenter.de musste man zum Austreten in einem Forenthread darum bitten.

## Entscheidung
- Recht „cancel account“ für angemeldete Mitglieder, feste Methode `user_cancel_reassign`: Bestätigung per E-Mail, Fragen und Antworten bleiben bei „Anonym“.
- Jede Kontolöschung (auch durch Admins) kommt in die Warteschlange `dc_matrix_leave`. `scripts/matrix-austritt.sh` löscht auf dem Server Benachrichtigungsraum und Matrix-Konto. Die Webanwendung bekommt keine Matrix-Admin-Rechte.
- `reassign_user_content` wird nicht eingebaut: Es überträgt Inhalte durch Admins auf ein anderes Konto und ermöglicht keinen Austritt.

## Folgen
- Ohne den Zeitplan für `scripts/matrix-austritt.sh` bleibt das Matrix-Konto bestehen.
- Nachrichten, die jemand im Chat an andere geschrieben hat, bleiben in deren Räumen bis zum Ablauf der Aufbewahrung (`erase` verbirgt sie nur für neu Hinzukommende).
- Das Drupal-Protokoll (`watchdog`) behält Einträge mit der alten Kontonummer, bis sie durch neuere verdrängt werden.
