# Verzeichnis von Verarbeitungstätigkeiten (Art. 30 DSGVO)

Verantwortlicher: `[Name, Anschrift, Kontakt]` · Datenschutzbeauftragter: `[falls benannt]`
Betrieb: Drupal Center, ≈ bis 1.000 Konten, ein Host (Docker Compose), keine Drittland-Übermittlung vorgesehen.

## V1 Konto und Anmeldung
| | |
|---|---|
| Zweck | Registrierung, Anmeldung, Passwort-Zurücksetzen |
| Betroffene | Nutzer mit Konto |
| Daten | Benutzername, E-Mail-Adresse, Passwort (nur als Hash), Registrierungs- und letzter Login-Zeitpunkt, Sprache, Rollen |
| Rechtsgrundlage | Art. 6 Abs. 1 lit. b (Nutzungsverhältnis) |
| Empfänger | keine; E-Mail-Versand über `[Mail-Dienstleister, AVV]` (**offen**: noch kein Mailserver konfiguriert) |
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
| Daten | Sitzungen (u. a. IP-Adresse, Drupal-Standard), Anmeldeversuchs-Zähler (IP/Konto), Drupal-Ereignisprotokoll (u. a. IP, URL), Synapse-Verbindungsdaten (IP) |
| Rechtsgrundlage | Art. 6 Abs. 1 lit. f (berechtigtes Interesse an Sicherheit) |
| Frist | Sitzung ≤ ca. 2,3 Tage nach letzter Aktivität; Anmeldeversuchs-Zähler 1 h (IP) bzw. 6 h (Konto); Ereignisprotokoll letzte 1.000 Einträge; Synapse-IP 28 Tage |
| Nicht erhoben | nginx-Zugriffslog (aus), Caddy-Zugriffslog (nicht aktiviert), Synapse-Log nur ab WARNING, keine Analyse-/Tracking-Dienste, keine externen Schriften/CDNs |

## V7 Lokale Anzeigeeinstellung
Hell/Dunkel wird im Browser (`localStorage`) gespeichert, nicht auf dem Server, kein Cookie. Keine Verarbeitung durch uns.

## Empfänger und Auftragsverarbeiter
| Stelle | Rolle | Stand |
|---|---|---|
| `[Hosting-Anbieter]` | Auftragsverarbeiter (Server, ggf. Backups) | **offen**, AVV nötig |
| `[Mail-Dienstleister]` | Auftragsverarbeiter (Passwort-Mails) | **offen** |
| drupal.org / updates.drupal.org | – | keine Anfragen (Update-Feeds aus) |
| Matrix-Föderation | – | aus |

## Hinweis Browser-Anfragen
Die SSO-Seiten von Synapse luden in der Standardvorlage Logos von matrix.org, riot.im und static.element.io, der Browser hätte diese Fremdserver kontaktiert. Die Vorlage ist ersetzt; im Browser-Test werden nur noch eigene Hosts angefragt (ADR-0024).
