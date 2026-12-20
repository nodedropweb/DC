# Verzeichnis von Verarbeitungstätigkeiten (Art. 30 DSGVO)

Verantwortlicher: `[Name, Anschrift, Kontakt]` · Datenschutzbeauftragter: `[falls benannt]`
Betrieb: Drupal Center, ≈ bis 1.000 Konten, ein Host (Docker Compose), keine Drittland-Übermittlung vorgesehen.

## V1 Konto und Anmeldung
| | |
|---|---|
| Zweck | Registrierung, Anmeldung, Passwort-Zurücksetzen |
| Betroffene | Nutzer mit Konto |
| Daten | Benutzername, E-Mail-Adresse, Passwort (nur als Hash), Registrierungs- und letzter Login-Zeitpunkt, Sprache, Rollen; Einmal-Links in Bestätigungs- und Passwort-Mails (laufen ab) |
| Rechtsgrundlage | Art. 6 Abs. 1 lit. b (Nutzungsverhältnis) |
| Empfänger | keine; E-Mail-Versand (Bestätigungs-, Passwort-Reset- und Statusmails; Modul `smtp`, ADR-0028) über `[Mail-Dienstleister, AVV]` (**offen**: Produktions-SMTP nicht festgelegt; im Dev-Stack nur Mailpit lokal, nur im Arbeitsspeicher). Registrierungsanfragen (Name, E-Mail) sieht bis zur Freigabe die Administration (Standard: Freigabe durch Admin) |
| Frist | bis zur Löschung des Kontos, siehe Löschkonzept |
| Speicherort | Drupal-Datenbank (MariaDB) |

## V2 Beiträge: Fragen, Antworten, Stimmen, Akzeptieren
| | |
|---|---|
| Zweck | Fragen-und-Antworten-Forum |
| Daten | Text der Beiträge, Benutzername als Autor, Zeitpunkt, Kategorie; abgegebene Stimmen (Konto, Ziel, Wert, Zeit); akzeptierte Antwort. **Keine IP-Adresse** (am Kommentar leer; Votes ohne IP-Hash) |
| Rechtsgrundlage | Art. 6 Abs. 1 lit. b |
| Empfänger | öffentlich sichtbar: Beiträge mit Benutzername. Stimmen sind nur als Summe sichtbar |
| Frist | Beiträge bis Kontolöschung, danach anonymisiert oder gelöscht (Löschkonzept) |

## V3 Öffentliches Profil und Reputation
| | |
|---|---|
| Zweck | Selbstdarstellung, Anerkennung (Reputation, Badges) |
| Daten | freiwillig: Rolle, Firma (Link), bis zu fünf Social-Links; berechnet (nicht gespeichert): Reputation, Badges |
| Rechtsgrundlage | Art. 6 Abs. 1 lit. a (Einwilligung durch freiwillige Eingabe) für die freiwilligen Felder; lit. b für Reputation |
| Empfänger | öffentlich sichtbar (Links mit `nofollow ugc noopener`) |
| Frist | bis zur Änderung/Löschung durch die Person |

## V4 Matrix-Benachrichtigung „Neue Antwort“ (optional)
| | |
|---|---|
| Zweck | private Matrix-Nachricht bei neuen Antworten auf eigene oder beantwortete Fragen |
| Daten | Opt-in-Flag, Raum-ID, Matrix-ID `@u<UID>:<Servername>` (pseudonym), Anzeigename = Benutzername, Nachricht „Neue Antwort auf „<Frage>“: <URL>“ (ohne Antworttext, ohne Autor), Thread-Abos als Flag |
| Rechtsgrundlage | Art. 6 Abs. 1 lit. a (Einwilligung, Opt-in, **standardmäßig aus**, jederzeit abschaltbar) |
| Empfänger | eigener Synapse-Server; **Föderation dauerhaft aus**, kein Push-Gateway, keine Statistik-Meldung |
| Frist | Nachrichten max. 365 Tage (Synapse-Retention); Danse-Ereignisse/-Benachrichtigungen 30 Tage; Push-Queue-Jobs 7 Tage; Flags/Raum-ID bis Kontolöschung |
| Speicherort | Drupal (`users_data`, Danse-Tabellen), Synapse (PostgreSQL) |

## V5 SSO-Anmeldung bei Matrix
| | |
|---|---|
| Zweck | Anmeldung bei Matrix ohne zweites Passwort (Drupal als OIDC-Anbieter) |
| Daten | Drupal-UID (als Matrix-ID-Teil), Benutzername; Scopes nur `openid profile`, **keine E-Mail** |
| Rechtsgrundlage | Art. 6 Abs. 1 lit. b / lit. a (nur wer Matrix nutzt) |
| Frist | Autorisierungscode und Access-Token 5 Minuten, abgelaufene werden per Cron gelöscht; keine Refresh-Tokens |

## V6 Sicherheit und Betrieb
| | |
|---|---|
| Zweck | Missbrauchsschutz, Fehleranalyse (Art. 32) |
| Daten | Sitzungen (u. a. IP-Adresse, Drupal-Standard), Anmeldeversuchs-Zähler (IP/Konto), Drupal-Ereignisprotokoll (u. a. IP, URL), Synapse-Verbindungsdaten (IP); Spam-Schutz siehe V8 |
| Rechtsgrundlage | Art. 6 Abs. 1 lit. f (berechtigtes Interesse an Sicherheit) |
| Frist | Sitzung ≤ ca. 2,3 Tage nach letzter Aktivität; Anmeldeversuchs-Zähler 1 h (IP) bzw. 6 h (Konto); Ereignisprotokoll letzte 1.000 Einträge; Synapse-IP 28 Tage |
| Nicht erhoben | nginx-Zugriffslog (aus), Caddy-Zugriffslog (nicht aktiviert), Synapse-Log nur ab WARNING, keine Analyse-/Tracking-Dienste, keine externen Schriften/CDNs |

## V7 Lokale Anzeigeeinstellung
Hell/Dunkel wird im Browser (`localStorage`) gespeichert, nicht auf dem Server, kein Cookie. Keine Verarbeitung durch uns.

## V8 Spam-Schutz (Honeypot)
| | |
|---|---|
| Zweck | Schutz von Registrierung, Passwort-Reset und Beitragsformularen vor automatisierten Absendungen (Art. 32), ohne Fremddienst (ADR-0029) |
| Betroffene | Besucher, die ein Formular absenden |
| Daten | Im Formular: verstecktes Feld und ein verschlüsselter Zeitstempel (ohne Personenbezug, kein Cookie). Nur bei **fehlgeschlagener** Absendung (Honeypot-Feld gefüllt oder Mindestzeit von 5 s unterschritten): Client-IP, Nutzer-ID (bei Anonymen 0) und Zeitpunkt in der Tabelle `honeypot_user`; die Wartezeit wächst je IP |
| Rechtsgrundlage | Art. 6 Abs. 1 lit. f (berechtigtes Interesse an Sicherheit) |
| Empfänger | keine; blockierte Versuche werden **nicht** ins Ereignisprotokoll geschrieben (`log: false`) |
| Frist | `expire` = 300 s; der Cron (alle 5 Minuten) löscht ältere Einträge, also spätestens nach rund 10 Minuten |
| Speicherort | Drupal-Datenbank (MariaDB) |
| Voraussetzung | In Produktion muss `REVERSE_PROXY_ADDRESSES` gesetzt sein, damit die echte Client-IP (nicht die des Proxys) gezählt wird |

## V9 Rolle „Moderation“
Personen mit der Rolle `moderator` können Fragen und Kommentare bearbeiten, Kommentare freigeben und Fragen löschen. Sie haben **keinen** Zugriff auf Nutzerverwaltung, E-Mail-Adressen, Konfiguration und Module (ADR-0029). Vergabe der Rolle nur durch die Administration.

## V10 Volltextsuche
| | |
|---|---|
| Zweck | Fragen, Antworten und FAQ auffindbar machen (ADR-0030) |
| Betroffene | Besucher, die suchen; Autoren der durchsuchten Beiträge |
| Daten | Suchanfrage nur im Moment der Abfrage (GET `/suche?keys=…`), **kein Suchprotokoll**, keine Speicherung der Begriffe; Suchindex: Titel, Beitragstext und Texte veröffentlichter Antworten sowie technische Felder (Typ, Kategorie, Änderungsdatum, Autor-ID für die Zugriffsprüfung). Unveröffentlichte Beiträge und zurückgehaltene Antworten sind nicht im Index |
| Rechtsgrundlage | Art. 6 Abs. 1 lit. b (Nutzung des Forums) bzw. lit. f für die Suche durch Besucher |
| Empfänger | keine; der Index liegt in der Drupal-Datenbank, es gibt keinen externen Suchdienst |
| Frist | Indexeinträge folgen dem Beitrag (Löschung des Beitrags entfernt den Eintrag); neue oder geänderte Antworten erscheinen nach dem nächsten Cron-Lauf (5 Minuten) |

## Empfänger und Auftragsverarbeiter
| Stelle | Rolle | Stand |
|---|---|---|
| `[Hosting-Anbieter]` | Auftragsverarbeiter (Server, ggf. Backups) | **offen**, AVV nötig |
| `[Mail-Dienstleister]` | Auftragsverarbeiter (Bestätigungs-, Passwort- und Statusmails) | **offen** |
| drupal.org / updates.drupal.org | – | keine Anfragen (Update-Feeds aus) |
| Matrix-Föderation | – | aus |

## Hinweis Browser-Anfragen
Die SSO-Seiten von Synapse luden in der Standardvorlage Logos von matrix.org, riot.im und static.element.io, der Browser hätte diese Fremdserver kontaktiert. Die Vorlage ist ersetzt; im Browser-Test werden nur noch eigene Hosts angefragt (ADR-0024).

## V11 Telegram-Hinweise und Discord-Ankündigungen (optional, ADR-0069)

| Feld | Inhalt |
|---|---|
| Zweck | Hinweis auf Neues per Telegram; Ankündigung neuer öffentlicher Inhalte in Discord |
| Daten | Telegram: Chat-ID, Verbindungscode (1 Stunde), Hinweistext mit Link. Discord: Titel und Link, keine Namen |
| Rechtsgrundlage | Telegram: Einwilligung (Profil, jederzeit widerrufbar). Discord: [PLATZHALTER: prüfen] |
| Empfänger | Telegram, Discord (Drittanbieter) [PLATZHALTER: Drittlandübermittlung prüfen] |
| Löschung | Chat-ID beim Trennen, bei „/stop“ und mit dem Konto; Discord-Nachrichten von Hand |
