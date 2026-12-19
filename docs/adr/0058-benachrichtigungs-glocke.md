# ADR-0058: Benachrichtigungs-Glocke aus den Danse-Meldungen

Status: akzeptiert (Dev) · Datum: 2026-12-19

## Kontext
Neue Antworten auf gefolgte Fragen erzeugt Danse bereits als Benachrichtigungen (ADR-0012, ADR-0022). Bisher kamen sie nur über den optionalen Matrix-Kanal an. Wer Matrix nicht nutzt, sah nichts. Danse speichert jede Benachrichtigung als eigene Einheit mit dem Merker „gesehen“, unabhängig vom Kanal.

## Entscheidung
- Neues Modul `dc_bell`. Es speichert **nichts zusätzlich**: Es liest die Danse-Benachrichtigungen des angemeldeten Mitglieds und nutzt das vorhandene Feld `seen`.
- Kopfzeile: Glocke mit Zähler der ungelesenen Meldungen (für Gäste nicht vorhanden). Sie klappt ohne Skript auf (`details`) und zeigt die sechs neuesten Meldungen, dazu „Alle ansehen“.
- Seite `/benachrichtigungen`: alle Meldungen der letzten 50, ungelesene fett, „Alle als gelesen markieren“ (Formular mit Token), Link zu „Abos verwalten“ (`/user/{uid}/subscriptions`).
- Ein Klick auf eine Meldung (`/benachrichtigungen/{id}/oeffnen`) markiert sie als gelesen und leitet zur Antwort. Nur die eigene Meldung lässt sich öffnen.
- Angezeigt wird nur, was das Mitglied ohnehin sehen darf: „Neue Antwort auf <Fragetitel>“ mit Link. Unveröffentlichte oder gelöschte Antworten und Fragen ohne Leserecht fallen weg. Kein Antworttext, kein Autorname, wie bei Matrix.
- Der Zwischenspeicher der Kopfzeile wird je Mitglied über das Etikett `dc_bell:<uid>` geleert, wenn Danse eine Benachrichtigung anlegt, ändert oder löscht.
- Aufbewahrung: Danse räumt Meldungen nach seiner eigenen Frist ab (30 Tage, `danse.settings: prune`). Die Glocke ändert daran nichts.

## Folgen
- Voraussetzung ist, dass Danse mit `danse_content` und dem Push Framework läuft (`scripts/setup-notifications.sh` aktiviert `dc_bell` mit).
- Weitere Meldungsarten (zum Beispiel Antwort angenommen) brauchen einen eigenen Text; bisher erscheinen nur Antworten.
- Kernel-Tests (3) prüfen Zugriff, Zähler, Fremdschutz, Wegfall unsichtbarer Antworten und die Leerung des Zwischenspeichers; sie laufen auf Drupal 11.5 und 12.0.1. Im Browser habe ich die Kopfzeile nur über das ausgelieferte HTML geprüft, nicht optisch.

## Nachtrag: Abzeichen, Anerkennung und genauere Texte (2026-12-19)
- **Abzeichen:** Wer ein Abzeichen bekommt, erhält eine Danse-Meldung, egal ob es automatisch erreicht oder von der Moderation verliehen wurde. `BadgeEngine::award()` ruft dafür den Hook `dc_badge_awarded` auf; `dc_bell` hört darauf und legt über ein eigenes Danse-Plugin (`dc_badge`, Nutzlast `BadgePayload`) ein Ereignis an. Das Konto folgt seinen eigenen Abzeichen immer (Abo-Schlüssel `dcbadge-<uid>` in `user.data`); die Nutzlast erlaubt Zugriff nur dem Empfänger. Danse legt die Benachrichtigung beim nächsten Lauf an.
- **Glückwunsch mit Grund und Bild:** Automatisch: „Herzlichen Glückwunsch! Du hast das Abzeichen „Erste Frage“ erhalten, weil du die erste Frage gestellt hast.“ Der Grund wird aus der Beschreibung des Abzeichens gebildet, aber nur bei der einfachen Form „Hat … <Partizip>“ (`Bell::reason()`); passt die Beschreibung nicht, steht kein Grund da, lieber nichts als einen schiefen Satz. Von der Moderation vergeben: „Das Team hat dir das Abzeichen „…“ verliehen.“ (Kennzeichen `-m` in der Ereignis-Referenz). Neben dem Text steht das Bild des Abzeichens (eigene Grafik von unserer Seite, per `img`, keine Fremdquelle).
- **Anerkennung:** Zwei neue Meldungsarten über das Danse-Plugin `dc_note` (Nutzlast `NotePayload`): „Gute Nachrichten: Deine Antwort auf „…“ wurde als Lösung angenommen.“ und „Deine Antwort auf „…“ wurde hilfreich bewertet.“ Beide gehen nur an den Verfasser der Antwort, nie mit Namen des Annehmenden oder Bewertenden. Wer seine eigene Antwort annimmt, bekommt keine Meldung. „Hilfreich“ wird gebündelt: gemeldet wird nur, wenn die Summe der Bewertungen 1, 5, 10, 25, 50 oder 100 erreicht („wurde schon 5-mal hilfreich bewertet“), nicht bei jeder Stimme. Ausgelöst über die Hooks `dc_answer_accepted` und `dc_answer_voted` aus `AcceptedAnswer` und `VoteManager`.
- **Antworten:** Die Texte unterscheiden jetzt, was passiert ist: „Jemand hat auf deine Antwort geantwortet in „…““, „Neue Antwort auf deine Frage „…““ und „Neue Antwort auf „…““ für Beiträge, denen man nur folgt. Wer eine Frage stellt oder beantwortet, folgt ihr automatisch (ADR-0022); die Meldungen entstanden schon vorher, jetzt sind sie in der Glocke unterscheidbar.
- **Matrix:** Für Abzeichen und Anerkennung schickt der Kanal einen kurzen Text ohne Einzelheiten („Neues für dich bei Drupal Center (Abzeichen oder Anerkennung)“ mit Link zur Liste der Meldungen); die Einzelheiten stehen in der Glocke auf der Seite.
- **Nicht gebaut:** Echte Push-Meldungen aufs Gerät (brauchen einen Push-Dienst von Google, Apple oder Mozilla, das widerspricht „keine fremden Dienste“) und eine Meldung bei neuer Reputationsstufe.
- Tests: Kernel-Tests für Texte, Abzeichen von der Vergabe bis zur Glocke (automatisch mit Grund und Bild, von Hand), Anerkennung (nur Verfasser, Bündelung, keine Selbstmeldung) und `Bell::reason()`; ein Text-Test für Matrix.

## Nachtrag: Neue Fragen in gefolgten Kategorien (2026-12-19)
- **Meldung:** „Neue Frage von *Name* in *Kategorie*: „Titel“. Magst du antworten?“, mit Link zur Frage. Der Name steht nur in der Glocke auf der Seite, wo er ohnehin öffentlich ist; der Matrix-Kanal bekommt nur „Neue Frage bei Drupal Center: „Titel“. Magst du antworten?“ mit Link, ohne Namen (ADR-0012).
- **Wer sie bekommt:** Mitglieder, die der Kategorie der Frage oder einer übergeordneten Kategorie folgen („Dieser Kategorie folgen“ auf der Seite der Kategorie, ein Link mit Token), und Mitglieder, die im eigenen Profil „Alle neuen Fragen in der Glocke melden“ eingeschaltet haben (standardmäßig aus). Der Fragesteller bekommt keine Meldung zur eigenen Frage. Es gibt bewusst keine Meldung an alle: Die Glocke würde bei jeder Frage voll laufen und bald ignoriert.
- **Wann:** Genau einmal, wenn die Frage veröffentlicht wird (neu angelegt oder nach der Freigabe durch die Moderation). Später geänderte Fragen melden nicht erneut; unveröffentlichte Fragen werden nicht gemeldet. Die Meldung kommt wie die anderen mit dem nächsten Danse-Lauf.
- **Technik:** Eigenes Danse-Plugin `dc_question` (Nutzlast `QuestionPayload`: Frage und Kategorien samt Oberkategorien; Zugriff nur für Konten, die die Frage sehen dürfen und nicht ihr Autor sind). Auslöser sind `node_insert` und `node_update` in `dc_bell`. Gespeichert wird nur ein Schalter je Kategorie und der Profil-Schalter im vorhandenen Abo-Speicher von Danse (`user.data`, Schlüssel `dccat-<tid>` und `dcq-all`); nichts Zusätzliches. `dc_forum` bekommt dafür nur den Änderungspunkt `hook_dc_forum_category_page_alter`. Die Seite „Benachrichtigungen“ zeigt die gefolgten Kategorien.
- **Nicht gebaut:** Gleiches für neue Handbuch-Beiträge und Ausschreibungen; Zusammenfassung mehrerer Fragen zu einer Meldung.
- Tests: drei Kernel-Tests (Kategorie samt Oberkategorie, Fragesteller und Nichtfolgende bekommen nichts, „alle“ und Entfolgen, nur bei Veröffentlichung und nur einmal) und ein Text-Test für Matrix.

