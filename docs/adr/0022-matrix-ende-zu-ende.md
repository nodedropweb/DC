# ADR-0022: Matrix-Ende-zu-Ende-Test – Befunde und Korrekturen

Status: akzeptiert · Datum: 2026-12-17

## Ablauf (Dev-Stack, echter Browser)
Opt-in im Profil → SSO-Login bei Matrix (Drupal als IdP) → Frage stellen → andere Person antwortet → Cron → Matrix-Direktnachricht.
Ergebnis: Einladung in einen privaten Raum, Nachricht von `@dcbot`: „Neue Antwort auf „<Frage>“: <URL>“ – **ohne Antworttext und ohne Autor**. Wiederholte Cron-Läufe erzeugten keine Duplikate. Nutzer ohne Opt-in bekommen weder Raum noch Nachricht.

## Befunde und Korrekturen
1. **SSO nur für Administratoren:** Normale Nutzer erhielten `access_denied`, weil `authenticated` die Berechtigung `grant simple_oauth codes` fehlte (frühere Tests liefen als Admin). Jetzt in `scripts/setup-oidc.sh`.
2. **Keine Benachrichtigung für den Fragesteller:** Danse benachrichtigt nur Abonnenten, und niemand abonnierte die Frage. `dc_pf_matrix` lässt Fragende und Antwortende ihrem Thread jetzt automatisch folgen (`ThreadFollowHooks`, Flag in `user.data`, verschwindet mit dem Konto; Zustellung entscheidet allein das Matrix-Opt-in). Kernel-Test ergänzt.
3. **Falscher Kommentartyp:** Das Danse-Ereignis war für Typ `comment` aktiv, das Forum nutzt `answer` → `scripts/setup-notifications.sh` setzt beide.

## Nicht geprüft
- Zustellung im Matrix-Client (Element) und Push aufs Handy; geprüft wurde per Client-API (`/sync`).
- Takt des `cron`-Dienstes (alle 5 Min.); Cron wurde manuell ausgelöst.
- Matrix-Konto erst nach erstem SSO-Login: ohne Konto wiederholt der Kanal bis 5× (Kernel-Test), im Browser nicht geprüft.
