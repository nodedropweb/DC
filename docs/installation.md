# Installation Schritt für Schritt (Ubuntu und WSL)

Diese Anleitung bringt das Drupal Center auf deinem eigenen Rechner zum Laufen, zum Ausprobieren und Entwickeln. Für einen echten Server gibt es zusätzlich [Systemanforderungen](systemanforderungen.md) und [Datensicherung](backup.md).

Es gibt zwei Wege, die sich nur im Teil „Vorbereitung“ unterscheiden:

- **A. Ubuntu** (Rechner, virtuelle Maschine oder Server mit Ubuntu 22.04, 24.04 oder neuer)
- **B. Windows 11 mit WSL 2** (Ubuntu läuft in Windows, der Browser bleibt in Windows)

Ab **Teil C** ist alles gleich.

> [!NOTE]
> Das Repository ist privat. Du brauchst einen GitHub-Zugang, der es lesen darf.

## Was du brauchst

| | Mindestens | Empfohlen |
|---|---|---|
| Arbeitsspeicher | 4 GB frei | 8 GB |
| Platz | 15 GB | 30 GB |
| Freie Ports | 80, 443 | zusätzlich 8025 (Mailpit) |
| Prozessor | 64-Bit, x86 oder ARM | 2 oder mehr Kerne |

Das ist wenig: Im Leerlauf brauchen alle Dienste zusammen etwa 400 MB Arbeitsspeicher, die Images rund 2,1 GB Platz. Getestet ist bisher nur x86-64, ARM sollte laufen (siehe [Systemanforderungen](systemanforderungen.md)).

Unter WSL bekommt Ubuntu standardmäßig die Hälfte des Arbeitsspeichers von Windows. Reicht das nicht, siehe Schritt B5.

---

## A. Vorbereitung unter Ubuntu

### A1. System aktualisieren und Grundwerkzeuge holen

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y ca-certificates curl git
```

### A2. Docker Engine einrichten

Das ist die offizielle Anleitung von Docker für Ubuntu in Kurzform ([docs.docker.com/engine/install/ubuntu](https://docs.docker.com/engine/install/ubuntu/)). Ältere Docker-Pakete der Distribution entfernen:

```bash
sudo apt remove -y docker.io docker-compose docker-compose-v2 docker-doc podman-docker containerd runc 2>/dev/null || true
```

Docker-Paketquelle eintragen:

```bash
sudo install -m 0755 -d /etc/apt/keyrings
sudo curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
sudo chmod a+r /etc/apt/keyrings/docker.asc
echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu $(. /etc/os-release && echo "${UBUNTU_CODENAME:-$VERSION_CODENAME}") stable" | sudo tee /etc/apt/sources.list.d/docker.list > /dev/null
sudo apt update
```

Docker mit Compose installieren:

```bash
sudo apt install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
```

### A3. Docker ohne `sudo` benutzen

```bash
sudo usermod -aG docker "$USER"
```

Danach **einmal abmelden und wieder anmelden** (oder `newgrp docker` in der Konsole). Prüfen:

```bash
docker run --rm hello-world
docker compose version
```

Beides muss ohne Fehler laufen. Weiter mit **Teil C**.

---

## B. Vorbereitung unter Windows 11 mit WSL 2

### B1. Ubuntu in WSL installieren

In **PowerShell als Administrator**:

```powershell
wsl --install -d Ubuntu-24.04
```

Danach Windows neu starten, falls verlangt. Beim ersten Start von Ubuntu legst du einen Benutzernamen und ein Passwort fest. Das Passwort braucht `sudo` später.

Prüfen, dass Ubuntu mit WSL 2 läuft (in PowerShell):

```powershell
wsl -l -v
```

In der Spalte `VERSION` muss `2` stehen. Steht dort `1`: `wsl --set-version Ubuntu-24.04 2`.

### B2. WSL aktuell halten

```powershell
wsl --update
```

### B3. Systemd einschalten (nur falls nötig)

Neuere Ubuntu-Images für WSL starten `systemd` schon. Das prüfst du in Ubuntu:

```bash
systemctl is-system-running
```

Kommt `running` oder `degraded`, ist alles gut. Kommt ein Fehler, in Ubuntu eintragen:

```bash
sudo tee /etc/wsl.conf > /dev/null <<'EOF'
[boot]
systemd=true
EOF
```

Dann in PowerShell `wsl --shutdown` und Ubuntu neu öffnen.

### B4. Docker in Ubuntu einrichten

Öffne Ubuntu und führe **die Schritte A1 bis A3 aus**. Wichtig:

- Docker läuft **in dieser einen Ubuntu-Distribution**. Installiere in anderen WSL-Distributionen kein zweites Docker oder schalte es dort ab (`sudo systemctl disable --now docker.service docker.socket`). Zwei Docker-Dienste in einem WSL-Netz überschreiben sich gegenseitig die Firewall-Regeln, dann zeigt die Seite 502 (siehe README, „Fehlersuche unter WSL 2“).
- Alternativ geht Docker Desktop mit eingeschalteter WSL-Anbindung. Dann entfällt A2, und es gilt dieselbe Regel: nur ein Docker.

### B5. Arbeitsspeicher festlegen (optional)

Windows-Datei `C:\Users\<dein Name>\.wslconfig`, zum Beispiel für 8 GB:

```ini
[wsl2]
memory=8GB
processors=4
```

Danach in PowerShell `wsl --shutdown` und Ubuntu neu öffnen.

### B6. Wichtig: im Linux-Dateisystem arbeiten

Lege das Projekt **in deinem Home-Verzeichnis von Ubuntu** ab (`~/DC`), **nicht** unter `/mnt/c/...`. Dort ist alles um ein Vielfaches langsamer, und Dateirechte stimmen nicht.

Weiter mit **Teil C**. Den Browser öffnest du ganz normal unter Windows.

---

## C. Das Drupal Center einrichten

Ab hier alles in der Ubuntu-Konsole (unter WSL: im Ubuntu-Fenster).

### C1. Code holen

```bash
cd ~
git clone https://github.com/nodedropweb/DC.git
cd DC
```

Da das Repository privat ist, fragt Git nach einem Zugang. Am einfachsten mit der GitHub-CLI:

```bash
sudo apt install -y gh
gh auth login
```

Dort „GitHub.com“, „HTTPS“ und die Anmeldung im Browser wählen und danach den `git clone` wiederholen.

### C2. Einstellungen und Geheimnisse anlegen

```bash
cp .env.example .env
./scripts/init-secrets.sh
```

`init-secrets.sh` erzeugt zufällige Passwörter in `secrets/` und überschreibt nie etwas, das schon da ist. Diese Dateien gehören nie in Git.

Die Voreinstellungen in `.env` passen für den lokalen Betrieb (Adresse `https://drupal.localhost`). Du musst nichts ändern.

### C3. Entwicklungsdatei einschalten

Die Entwicklungsdatei fängt alle Mails lokal ab (Mailpit), damit nichts den Rechner verlässt. Sag Docker Compose, dass es beide Dateien benutzen soll:

```bash
export COMPOSE_FILE=compose.yaml:compose.dev.yaml
```

Das gilt nur für die aktuelle Konsole. Soll es immer gelten:

```bash
echo 'export COMPOSE_FILE=compose.yaml:compose.dev.yaml' >> ~/.bashrc
```

(Du kannst die Zeile auch in `.env` eintragen: `COMPOSE_FILE=compose.yaml:compose.dev.yaml`.)

### C4. Container bauen und starten

```bash
docker compose up -d --build
```

Beim ersten Mal lädt Docker Images und baut PHP, das dauert einige Minuten. Prüfen, ob alles „healthy“ ist:

```bash
docker compose ps
```

Warte, bis in der Spalte Status bei keinem Dienst mehr `starting` steht (bei Diensten mit Gesundheitsprüfung muss dort `healthy` stehen).

### C5. Drupal installieren

```bash
./scripts/install-drupal.sh
```

Das Skript holt die PHP-Pakete und installiert Drupal. **Am Ende gibt es den Admin-Zugang aus** (`Admin-Login: admin / …`). Schreib das Passwort sofort auf, es wird nirgends gespeichert.

### C6. Funktionen einrichten

Pflicht, einmalig:

```bash
./scripts/setup-community.sh
```

Das schaltet Forum, FAQ, Profil und das Theme ein. Danach, je nachdem, was du ausprobieren willst, einmalig:

```bash
./scripts/setup-seiten.sh        # Impressum, Datenschutz, Kontakt, Team, Verhaltensregeln
./scripts/setup-suche.sh         # Volltextsuche
./scripts/setup-spamschutz.sh    # Spam-Schutz und Rolle „Moderation“
./scripts/setup-mail.sh          # Mailversand und Registrierung (Mails landen in Mailpit)
./scripts/setup-neuigkeiten.sh   # Neuigkeiten, Versionen, Sicherheitsmeldungen
./scripts/setup-medien.sh        # externe Videos und Bilder nach Klick
./scripts/setup-mediathek.sh     # Medienbibliothek, Lightbox, mobil optimierte Bilder; liest vorhandene Bilder ein
./scripts/setup-rundgaenge.sh     # geführte Rundgänge für Besucher und Administration
./scripts/setup-admin-uebersicht.sh # einheitlicher Einstieg in die Verwaltung unter /admin/dc
./scripts/setup-usergroups.sh    # Liste der Usergroups
./scripts/setup-verwaltung.sh    # Verwaltungsseiten
./scripts/setup-theme-eu.sh      # zweites Theme „Drupal EU“
```

Die vollständige Liste mit allen weiteren Skripten steht im [README](../README.md#schnellstart-entwicklung).

### C7. Im Browser öffnen

Öffne **https://drupal.localhost** und melde dich mit `admin` und dem Passwort aus Schritt C5 an. Unter WSL funktioniert das direkt im Windows-Browser. Mails der Seite siehst du unter **http://localhost:8025**.

Hast du das Passwort vergessen, erzeugt dieser Befehl einen Anmeldelink:

```bash
docker compose exec php vendor/bin/drush uli
```

#### Zertifikatswarnung

Der Proxy (Caddy) stellt für `*.localhost` ein eigenes Zertifikat aus, dem dein Browser nicht von sich aus traut. Du bekommst eine Warnung („Datenschutzfehler“, „Verbindung nicht sicher“).

- **Einmalig durchklicken** geht in jedem Browser über „Erweitert“ und „Weiter zu drupal.localhost“.
- **Dauerhaft vertrauen** (empfohlen, dann stimmt auch der Schloss-Hinweis): Zertifikat der Caddy-CA aus dem Container holen und in Windows als vertrauenswürdig eintragen.

Unter **Windows mit WSL**:

```bash
docker compose cp proxy:/data/caddy/pki/authorities/local/root.crt /tmp/caddy-root.crt
certutil.exe -addstore -user Root "$(wslpath -w /tmp/caddy-root.crt)"
```

Windows fragt, ob du dem Zertifikat vertrauen willst: Bestätige das. Danach den Browser neu starten. (Firefox hat einen eigenen Speicher: dort unter Einstellungen, Datenschutz, Zertifikate importieren.)

Unter **Ubuntu mit Desktop**:

```bash
docker compose cp proxy:/data/caddy/pki/authorities/local/root.crt /tmp/caddy-root.crt
sudo cp /tmp/caddy-root.crt /usr/local/share/ca-certificates/caddy-root.crt
sudo update-ca-certificates
```

Chrome und Firefox unter Linux nutzen oft einen eigenen Speicher; importiere die Datei dort unter Einstellungen, Datenschutz und Sicherheit, Zertifikate verwalten, Zertifizierungsstellen.

> [!NOTE]
> Löschst du die Docker-Volumes (`docker compose down -v`), erzeugt Caddy beim nächsten Start ein **neues** Zertifikat. Dann musst du das Vertrauen wie oben noch einmal einrichten.

---

## D. Alltag

| Was | Befehl |
|---|---|
| Starten | `docker compose up -d` |
| Anhalten (Daten bleiben) | `docker compose stop` |
| Abschalten (Daten bleiben) | `docker compose down` |
| Alles löschen, auch Datenbank | `docker compose down -v` (danach wieder ab C4) |
| Zustand ansehen | `docker compose ps` |
| Protokoll von PHP | `docker compose logs -f php` |
| Drupal-Befehle | `docker compose exec php vendor/bin/drush <Befehl>` |
| Cache leeren | `docker compose exec php vendor/bin/drush cr` |
| Tests | `./scripts/test.sh` |

Neuen Stand holen:

```bash
git pull
docker compose up -d --build
docker compose exec php composer install --no-interaction
docker compose exec php vendor/bin/drush updatedb -y
docker compose exec php vendor/bin/drush cr
```

### Chat (Matrix), optional

```bash
./scripts/setup-oidc.sh
docker compose --profile matrix up -d
docker compose restart synapse
```

Der Chat braucht mehr Arbeitsspeicher (etwa 200 MB zusätzlich) und eigene Hostnamen. Die Voreinstellungen in `.env` genügen lokal. Näheres in den [Systemanforderungen](systemanforderungen.md).

## Wenn etwas nicht klappt

| Beobachtung | Ursache und Abhilfe |
|---|---|
| `permission denied` bei `docker` | Du bist noch nicht in der Gruppe `docker` (Schritt A3). Abmelden und wieder anmelden. |
| `port is already allocated` bei 80 oder 443 | Ein anderer Webserver belegt den Port. Anhalten (`sudo systemctl stop apache2 nginx`) oder umleiten. |
| Unter WSL zeigt die Seite **502** | Docker läuft in mehreren WSL-Distributionen. Nur eine behalten (siehe B4 und README, „Fehlersuche unter WSL 2“). |
| Browser zeigt Zertifikatswarnung | Siehe „Zertifikatswarnung“ in Schritt C7. |
| `drupal.localhost` wird nicht gefunden | Chrome und Edge lösen `*.localhost` selbst auf. Bei anderen Browsern oder Programmen in `/etc/hosts` (Linux) bzw. `C:\Windows\System32\drivers\etc\hosts` (Windows, als Administrator) die Zeile `127.0.0.1 drupal.localhost` ergänzen. |
| Container starten nicht, „no space left“ | Platz schaffen: `docker system prune` (löscht ungenutzte Images und Container, nicht deine Daten in Volumes). |
| Alles langsam unter WSL | Projekt liegt unter `/mnt/c`. Nach `~/DC` verschieben (B6). |
| `install-drupal.sh` scheitert früh | Container noch nicht „healthy“: warten (`docker compose ps`) und wiederholen. |
