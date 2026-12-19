# Sicherung und Wiederherstellung

## Was gesichert wird
| Datei | Inhalt |
|---|---|
| `drupal.sql.gz.gpg` | Drupal-Datenbank (ohne Inhalte von Cache, Sitzungen, Protokollen) |
| `synapse.dump.gpg` | Matrix-Datenbank (ohne IP-Tabelle und Einmalschlüssel) |
| `drupal-files.tar.gz.gpg`, `drupal-private.tar.gz.gpg` | hochgeladene und private Dateien |
| `synapse-data.tar.gz.gpg` | Signaturschlüssel und Medien von Synapse |
| `secrets.tar.gz.gpg` | Ordner `secrets/` |

**Nicht enthalten:** `.env` (getrennt an einem sicheren Ort ablegen), TLS-Zertifikate (holt der Proxy neu), Redis (nur Zwischenspeicher).

## Einmal einrichten
Den Schlüssel auf dem eigenen Rechner erzeugen, **nicht** auf dem Server:

```sh
gpg --quick-generate-key "Drupal Center Backup" rsa4096 encr
gpg --armor --export "Drupal Center Backup" > backup-public.asc
```

Nur `backup-public.asc` auf den Server kopieren (z. B. `/etc/dc/`). Den privaten Schlüssel und sein Kennwort gut verwahren: **Ohne ihn ist jede Sicherung wertlos.**

Zeitplan auf dem Server (`/etc/cron.d/dc-backup`, Pfad anpassen):

```
15 3 * * * root cd /opt/dc && DC_BACKUP_PUBKEY=/etc/dc/backup-public.asc scripts/backup.sh >>/var/log/dc-backup.log 2>&1
```

Standard: `/var/backups/dc`, 14 Tage (`DC_BACKUP_DIR`, `DC_BACKUP_TAGE`). Alte Stände werden nur nach einem erfolgreichen Lauf entfernt.

**Zusätzlich nötig:** Die Ordner regelmäßig auf einen zweiten Rechner kopieren. Eine Sicherung nur auf demselben Server hilft bei dessen Ausfall nicht. Eine Meldung bei ausbleibender Sicherung gibt es noch nicht.

## Prüfen
Spielt die Datenbanken in Wegwerf-Container ein; die laufende Seite bleibt unberührt. Braucht Docker und den privaten Schlüssel:

```sh
scripts/backup-pruefen.sh /pfad/zu/dc-backup-JJJJMMTT-HHMMSS
```

## Wiederherstellen (neuer Server)
Überschreibt Daten. Diese Schritte sind noch nicht am Stück auf einem neuen Server geprobt.

1. Repo klonen, `.env` zurücklegen, `B=/pfad/zur/sicherung`.
2. Geheimnisse: `gpg -d "$B/secrets.tar.gz.gpg" | tar xzf -`
3. Stack einmal starten (legt Volumes und leere Datenbanken an), dann `docker compose --profile matrix stop web php cron synapse`.
4. Drupal-Datenbank:
   `gpg -d "$B/drupal.sql.gz.gpg" | gunzip | docker compose exec -T drupal-db sh -c 'MYSQL_PWD=$(cat /run/secrets/drupal_db_password) mariadb -udrupal drupal'`
5. Matrix-Datenbank:
   `gpg -d "$B/synapse.dump.gpg" | docker compose --profile matrix exec -T synapse-db pg_restore -U synapse -d synapse --clean --if-exists --no-owner`
6. Dateien, je Volume (`drupal_files`, `drupal_private`, `synapse_data`):
   `gpg -d "$B/drupal-files.tar.gz.gpg" | docker run --rm -i -v dc_drupal_files:/v busybox:1.37 tar xzf - -C /v`
7. `docker compose --profile matrix up -d`, dann `docker compose exec php vendor/bin/drush cr`.

## Datenschutz
Gelöschte Konten und Beiträge bleiben bis zum Ablauf der Frist in den Sicherungen. Nach einer Wiederherstellung müssen zwischenzeitliche Löschungen wiederholt werden. Die Frist gehört in die Datenschutzerklärung.

`scripts/deploy.sh` legt vor jedem Release zusätzlich eine **unverschlüsselte** Datenbankkopie unter `deploy/backups/` ab; diese wird nicht automatisch gelöscht.
