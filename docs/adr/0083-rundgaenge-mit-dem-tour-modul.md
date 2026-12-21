# ADR-0083: Geführte Rundgänge für Besucher und Administration (Modul Tour)

Status: akzeptiert (Dev) · Datum: 2026-12-21

## Kontext
Neue Besucher finden sich im Forum nicht sofort zurecht (suchen, fragen, bewerten, Abzeichen). Die Administration hat eigene Werkzeuge (Abzeichen verwalten und vergeben, Medien), deren Bedienung nicht auf den ersten Blick klar ist. Gewünscht sind Rundgänge für beide Gruppen, möglichst mit einem Drupal-Modul, das auch für Drupal 12 gepflegt wird.

## Entscheidung
- **Modul:** `drupal/tour` 3.0.1. Es setzt das Core-Modul Tour fort, das in Drupal 11 aus dem Kern genommen wurde (`core_version_requirement: ^11.3 || ^12`, also kein Hindernis für Drupal 12). Rundgänge sind Konfiguration (`tour.tour.*`), die Bibliothek (Shepherd 13) liegt gebündelt im Modul, es braucht kein npm. `tour_ui` (Drupal 9/10) ist nicht nötig, das Modul bringt seine Bearbeitungsseiten selbst mit (`/admin/config/user-interface/tour`).
- **Eigenes Modul `dc_tours`:** Es enthält unsere Rundgänge in `config/optional`, setzt bei der Installation das Recht `access tour` für Gäste und Mitglieder (Ändern bleibt bei `administer tour`) und platziert den Block „Tour button“ im Theme (Region `secondary_menu`, nicht auf Admin-, Bearbeiten- und Anmeldeseiten). In der Administration erscheint der Knopf im Top-Bar der neuen Navigation von Drupal 11.5.
- **Aufruf:** Der Knopf „Rundgang“ oder `?tour` an der Adresse; Alt+T ist die Tastenkombination des Moduls.
- **Besucher-Rundgänge:** `dc_willkommen` (Startseite, 6 Schritte), `dc_frage_stellen` (neue Frage, 5 Schritte), `dc_frage_lesen` (Frage mit Antworten, 3 Schritte).
- **Administrations-Rundgänge:** `dc_admin_abzeichen`, `dc_admin_abzeichen_verleihen` (ADR-0051/0061/0082) und `dc_admin_medien` (ADR-0080/0081).
- **Zuordnung:** nach Routenname und Parametern (`node.add` mit `node_type: question`, `entity.node.canonical` mit `bundle: question`). Die Stellen auf der Seite werden über CSS-Selektoren bestimmt.
- **Aussehen:** Auf der öffentlichen Seite übernimmt `dc_theme/css/tour.css` das Aussehen über `libraries-extend` (`tour/tour-styling`, `tour/tour-block-styling`) mit den Tokens `--dc-*`; Palette und Hell/Dunkel gelten dadurch automatisch. In der Verwaltung hängt `dc_tours` das Stylesheet `css/admin.css` an (Variablen `--admin-color-*` des Admin-Themes), weil sich ein Core-Theme nicht erweitern lässt. Beide Stylesheets verdoppeln die Klasse `.shepherd-element`, um die Regel `.shepherd-enabled.shepherd-element` des Moduls zu überstimmen.
- **Effekte:** Ein Fortschrittsbalken (`dc_tours/js/progress.js`, liest nur den Zählertext), weiches Einblenden und ein Pulsring um das Ziel (`dc_tours/css/progress.css`); bei „weniger Bewegung“ ohne Animation. Nichts wird gespeichert oder nachgeladen.
- **Privacy:** Keine Anfragen an Dritte, keine Cookies, kein Tracking. Im Quelltext des Moduls und der gebündelten Bibliothek kommen weder Cookies noch Local Storage noch Session Storage vor; der Server erfährt nicht, wer welchen Rundgang gesehen hat.

## Folgen und offene Punkte
- **Weitere Rundgänge:** Antworten schreiben, Profil und Abzeichen, Neuigkeiten und Veranstaltungen, Moderation, Textformate, Objektspeicher. Sie sind Konfiguration und lassen sich im Admin-Bereich anlegen und mit `drush config:export` ins Modul übernehmen.
- **Selektoren sind Theme-abhängig:** Ändert sich das Markup von `dc_theme`, müssen die Selektoren angepasst werden. Der Kernel-Test prüft Aufbau und Texte, nicht das Markup; die Stellen habe ich im Browser geprüft.
- **Mitglieder mit eigenen Schritten:** Der Rundgang „Frage stellen“ erscheint nur Mitgliedern (Gäste haben dort kein Recht).
- **Einwilligung:** Die Anzeige eines Rundgangs ist eine reine Bedienhilfe ohne Datenverarbeitung; ein Hinweis in der Datenschutzerklärung ist nicht nötig, solange keine Zähler dazukommen.
- **Drupal 12:** `drupal/tour` unterstützt `^12`. Das Modul ist vom Maintainer erklärt „stuck on Shepherd v13“ wegen der Lizenz der neuen Versionen; das ist ein Pflegehinweis, kein Blocker.
- **Offen:** Die Administration (Top-Bar-Knopf) habe ich nur mit Konto 1 gesehen, die Besucher-Ansicht nur per Abruf ohne Anmeldung (Knopf und Skript sind da). Wie die Rundgänge in Übersetzungen (Französisch, Englisch) laufen, ist nicht geprüft.
