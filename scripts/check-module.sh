#!/usr/bin/env bash
# Prüft ein Drupal-Contrib-Modul über die öffentliche Drupal.org-API (api-d7), z. B.:
#   ./scripts/check-module.sh danse
# Zeigt Sicherheits-Coverage, Nutzungszahlen, Issue-Queue und Änderungsdatum – als Entscheidungshilfe
# vor dem Aufnehmen eines Moduls (siehe docs/drupalorg-cli.md).
set -euo pipefail
[ $# -eq 1 ] || { echo "Aufruf: $0 <machine_name>" >&2; exit 2; }
name="$1"
[[ "$name" =~ ^[a-z0-9_]+$ ]] || { echo "Ungültiger Modulname" >&2; exit 2; }
curl -fsS -m 40 -H 'Accept: application/json' \
  "https://www.drupal.org/api-d7/node.json?field_project_machine_name=${name}" | python3 -c '
import json, sys, datetime
d = json.load(sys.stdin)
if not d.get("list"):
    sys.exit("Kein Projekt gefunden")
n = d["list"][0]
cov = n.get("field_security_advisory_coverage")
print("Projekt:        ", n.get("title"))
print("Sicherheits-Coverage:", cov, "" if cov == "covered" else "  <-- KEIN Security-Team-Schutz, nur mit Begründung einsetzen")
usage = n.get("project_usage") or {}
print("Nutzung (Sites):", ", ".join(f"{k}: {v}" for k, v in usage.items()) or "unbekannt")
print("Issue-Queue:    ", "auf drupal.org" if n.get("field_project_has_issue_queue") else "GitLab-Work-Items (git.drupalcode.org)")
print("Releases:       ", "ja" if n.get("field_project_has_releases") else "nein")
print("Zuletzt geändert:", datetime.datetime.fromtimestamp(int(n["changed"])).date())
print("Link:           ", n.get("url"))
'
