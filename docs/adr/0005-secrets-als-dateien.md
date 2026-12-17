# ADR-0005: Secrets als Dateien
**Status:** vorgeschlagen · **Datum:** 2026-12-17
**Kontext:** Umgebungsvariablen landen in `docker inspect`, Logs und Crash-Dumps.
**Entscheidung:** Secrets liegen als Dateien in `./secrets` (nicht versioniert), werden als Compose-Secrets nach `/run/secrets` gemountet; Dienste nutzen `*_FILE`-Varianten bzw. Rendering beim Start. `scripts/init-secrets.sh` erzeugt Zufallswerte.
**Folgen:** Kein Secret im Repo oder in `.env`. Für Produktion später Docker Swarm Secrets/SOPS/Vault prüfen.
