# ADR-0082: Rechte für Bild-Uploads im Forum

Status: akzeptiert (Dev) · Datum: 2026-12-21

## Kontext
Mit ADR-0081 kann der Editor des Forums (Fragen und Antworten) Bilder hochladen. Das Textformat `forum_html` dürfen alle angemeldeten Mitglieder benutzen. Ohne Regel dürfte also jedes frisch angelegte Konto Dateien auf unseren Speicher legen: Speicherverbrauch, Missbrauch durch Wegwerf-Konten, Bilder mit rechtswidrigem Inhalt und Kosten beim externen Anbieter.

## Entscheidung
- **Wer darf:** Angemeldete Mitglieder mit dem Abzeichen „Mitglied“ (Reputation ab 50, ADR-0051/0057). Dazu alle mit dem Recht `upload forum images` („Bilder im Forum ohne Abzeichen hochladen“). Das hat die Moderation (`moderator`), das Update `dc_media_update_11001` und die Installation geben es ihr. Gäste nie.
- **Kein eigener Rollenabgleich:** Die Prüfung liest das Abzeichen bei jedem Aufruf (`ForumUploadPolicy`). Wird es entzogen, endet das Recht sofort, ohne Rolle, Cron oder Cache. Zusätzliche Sperre für Einzelne gibt es so über das Entziehen des Abzeichens durch die Moderation (ADR-0061).
- **Wo es gilt:** Auf der Upload-Adresse von CKEditor 5 (`ckeditor5.upload_image`) hängt ein Zugriffsprüfer (`_dc_media_forum_upload`). Er betrifft nur die Formate in `ForumUploadPolicy::EDITORS` (heute `forum_html`); andere Formate bleiben wie bisher. Das ist die eigentliche Sperre; der Server entscheidet, nicht der Browser.
- **Bedienung:** `hook_editor_js_settings_alter` nimmt Mitgliedern ohne Recht den Knopf „Bild vom Computer hochladen“ und die Upload-Einstellung des Editors (`drupalImageUpload`) aus dem Editor. Sie sehen den Knopf gar nicht und bekommen so keine Fehlermeldung. Bilder per Link (ADR-0065) bleiben für alle da.
- **Grenzen bleiben:** höchstens 5 MB und 4000 Pixel je Bild (ADR-0081), Entfernen der Metadaten (ADR-0080), Dateien ohne Beitrag werden vorläufig und später gelöscht.

## Warum das Abzeichen „Mitglied“
Es verlangt etwas Mitarbeit (Reputation 50 entsteht aus Fragen, Antworten und Bewertungen), ist schon da, in den Regeln erklärt und von der Moderation entziehbar. Eine feste Wartezeit wie bei einem Konto-Alter hilft gegen Wegwerf-Konten weniger. „Stammgast“ (500) wäre für Hilfe-Fragen von Neulingen zu hoch: Wer eine Frage mit Bildschirmfoto stellt, ist meist neu.

## Folgen und offene Punkte
- Wer neu ist, kann seine erste Frage mit einem Bildschirmfoto nur über einen Bild-Link stellen (zum Beispiel von einem Bilddienst) oder muss erst Reputation sammeln. Das ist gewollt und steht als Hinweis unter dem Textfeld der Frage und der Antwort (`EditorHooks::addUploadHint`, nur für Konten ohne Recht): Abzeichen „Mitglied“ mit 50 Punkten, bis dahin „Bild per Link“ (Einwilligung vor dem Laden), vorher Passwörter und persönliche Daten aus Bildschirmfotos entfernen.
- Eine Menge-Obergrenze je Mitglied und Tag gibt es noch nicht; bei Missbrauch durch Mitglieder mit Abzeichen bleibt das Entziehen.
- Das Abzeichen „Mitglied“ vergibt die Engine bei Aktivität des Kontos (Beitrag, Bewertung, Profiländerung) und nebenbei per Cron (25 Konten je Lauf, `BadgeHooks::cron`). Wer die 50 Punkte erreicht, hat das Recht also sofort nach der nächsten Aktivität; ältere Konten holt Cron nach.
- Getestet: Kernel-Test `ForumUploadPolicyKernelTest` (neues Konto gesperrt, Abzeichen öffnet, Entzug schließt, anderes Abzeichen reicht nicht, Recht umgeht, Gäste nie, andere Formate unberührt, Route trägt die Prüfung) und die Editor-Einstellungen für ein neues Konto und für Konto 1 auf dem Teststack. Nicht getestet: ein echter Upload mit einem Konto ohne Abzeichen im Browser (Anmeldung nur durch den Nutzer).
