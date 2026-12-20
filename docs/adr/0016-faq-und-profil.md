# ADR-0016: FAQ als Inhaltstyp, freiwillige Profilangaben

Status: akzeptiert · Datum: 2026-12-17

## Kontext
Wunsch des Besitzers: FAQ per vorhandenem Modul oder neu, **nachträglich bearbeitbar**. Profile mit Rolle (Member, Entwickler …), Firmenlink und sozialen Netzwerken.

## FAQ
- Modul `drupal/faq` geprüft: Security-Coverage ja, aber Core nur ^8.8–^10 → **nicht für Drupal 11 nutzbar**.
- Eigenes Modul `dc_faq`: Inhaltstyp `faq` (Titel = Frage, `field_faq_answer`, `field_faq_weight` für die Reihenfolge), Seite `/faq` mit aufklappbaren Einträgen (SDC `faq-item`, `<details>`, ohne JavaScript), Menülink im Hauptmenü.
- **Bearbeitung** über die normale Drupal-Oberfläche (Node-Formular, Revisionen) durch die Rolle `faq_editor` (nur FAQ-Rechte, keine Benutzer-/Node-Administration).
- Antworttext mit eigenem Textformat `faq_html` (Whitelist-Tags, `nofollow`, Skripte werden entfernt – getestet). WYSIWYG-Editor siehe ADR-0026.

## Profil (`dc_profile`)
- Felder am Benutzer, alle **freiwillig**: `field_dc_role` (Member, Entwickler, Agentur, Unternehmen, Maintainer – **Selbstauskunft, nicht geprüft**), `field_dc_company` (Name + https-Link), `field_dc_social` (bis zu 5 Links).
- Externe Links werden mit `rel="nofollow ugc noopener"` und `target=_blank` ausgegeben.
- Anzeige im Profil ersetzt kein Verifizierungsverfahren; Aussagen wie „verifizierter Entwickler“ gibt es bewusst nicht.

## Privacy by Design
- Es erscheint nur, was der Nutzer selbst einträgt; nichts wird vorbelegt. Löschung des Kontos löscht die Feldwerte mit.
- Wer Profile sehen darf, steuert die Berechtigung `access user profiles` (Standard nach Installation prüfen; für Produktion bewusst festlegen).
- Für die Verarbeitung (Rolle, Firma, Links) ist im Verzeichnis der Verarbeitungstätigkeiten (Schritt 5) die Rechtsgrundlage „Einwilligung durch freiwillige Eingabe“ aufzunehmen.

## Offen
Nicht im Browser getestet (Kernel-Tests decken Konfiguration, Rendering, Filter, Sortierung und Rolle ab).

## Nachtrag 2026-12-20: „Über mich“ und eigene Website
Beides freiwillig und öffentlich. „Über mich“ ist reiner Text ohne anklickbare Links, die Website ein einzelner Link mit `nofollow ugc`. Das Abzeichen „Autobiograf“ gibt es für ein ausgefülltes „Über mich“, vorher genügten zwei beliebige Angaben oder ein Bild. Bereits verliehene Abzeichen bleiben.
