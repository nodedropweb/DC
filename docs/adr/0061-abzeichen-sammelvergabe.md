# ADR-0061: Abzeichen an viele Mitglieder auf einmal verleihen und entziehen

Status: akzeptiert (Dev) · Datum: 2026-12-19

## Kontext
Bisher gab es unter `/admin/config/people/badges/grant` ein Formular für **ein** Mitglied und **ein** Abzeichen. Geprüft (2026-12-19): Verleihen und Entziehen geht für jedes aktive Abzeichen, auch für die automatischen; das Recht „Abzeichen verleihen und entziehen“ hat aber nur die Rolle Moderation, „Abzeichen verwalten“ hat keine Rolle (nur Konto 1 darf alles). Es gab keine Liste, wer welches Abzeichen hat, und keine Sammelvergabe. Gewünscht war eine bessere Oberfläche, zum Beispiel mit Views Bulk Operations (VBO).

## Entscheidung
- **Eigene Sammelseite statt VBO.** `views_bulk_operations` 4.4.x erklärt nur `^10.3 || ^11`; es wäre ein weiterer Stolperstein für Drupal 12 (wie `comment_mover`). Die Seite braucht kein Zusatzmodul.
- Die Seite `dc_community.badge_grant` (gleicher Pfad) sucht und filtert Mitglieder (Name enthält, Rolle, Konten aktiv/gesperrt/alle, „hat“ oder „hat nicht“ ein bestimmtes Abzeichen), zeigt je Mitglied Rollen und vorhandene Abzeichen (✎ = von Hand verliehen) mit Seitenblätterung (50 je Seite), erlaubt Ankreuzen, „alle Treffer der Suche“ (höchstens 5000) und mehrere Abzeichen zugleich.
- **Verleihen** und **Entziehen** laufen über `BadgeEngine` wie bisher (Cache, Hooks, Glückwunsch-Meldung in der Glocke bleiben). Gesperrte Konten bekommen keine Abzeichen. Entziehen und Vorgänge ab 10 Mitgliedern fragen vorher nach.
- Die Seite erreicht, wer „Abzeichen verleihen und entziehen“ **oder** „Abzeichen verwalten“ hat. In der Abzeichen-Liste führt die Zahl „Vergeben“ zur Mitgliederliste dieses Abzeichens, und „Verleihen“ öffnet die Seite mit „hat nicht“.
- Dienst `dc_community.badge_bulk` (`BadgeBulk`) hält Suche und Vergabe; das Formular ist dünn.

## Folgen
- Keine zusätzliche Speicherung; nur Moderation und Verwaltung sehen die Liste, die Abzeichen zeigt auch solche, die das Mitglied im Profil ausgeblendet hat.
- Beim Verleihen an viele bekommen alle die Glückwunsch-Meldung; bei „Entziehen“ gibt es keine.
- Wer die Verwaltung außerhalb von Konto 1 übernehmen soll, braucht eine Rolle mit „Abzeichen verwalten“ (Entscheidung des Teams, es gibt noch keine Administrator-Rolle).
- Nicht gebaut: Export/Import der Vergabe als Datei, Verleihen mit Ablaufdatum.
- Tests: Verleihen/Entziehen aller Katalog-Abzeichen, Suche (Name, Rolle, hat/hat nicht, gesperrt), Formular und Routenrecht. Im Browser auf dem Dev-Stack mit Testkonten durchgespielt (Suchen, Verleihen, Filter „hat“, Rückfrage beim Entziehen); die Testkonten sind gelöscht.

## Nachtrag: Einträge im Verwaltungsmenü und Links im Frontend (2026-12-19)
- **Ursache für den fehlenden Eintrag:** Der Menüpunkt „Abzeichen“ hing an der Eltern-ID `system.admin_config_people`, die es nicht gibt; er landete deshalb in keinem Bereich. Richtig sind `user.admin_index` (Konfiguration → Personen) und `entity.user.collection` (Personen, `/admin/people`).
- **Verwaltung:** „Abzeichen“ steht jetzt unter „Personen“ (mit „Projekte bestätigen und bearbeiten“ und „Abzeichen verleihen und entziehen“ darunter) und zusätzlich unter „Konfiguration → Personen“. Auf der Seite „Personen“ gibt es die Schaltflächen „Abzeichen verwalten“ und „Abzeichen verleihen“.
- **Frontend:** Im Konto-Menü der Kopfzeile erscheinen „Verwaltung“ (Link zur Verwaltung; Drupal zeigt ihn nur, wenn mindestens ein Unterpunkt erlaubt ist) und „Abzeichen vergeben“ (für die Moderation, die den Verwaltungsbereich nicht sieht). Wer die Rechte nicht hat, sieht beides nicht.
- Ein Test prüft die Eltern der Menüpunkte, die Schaltflächen und die Sichtbarkeit je Rechte.
