#!/usr/bin/env bash
# Aktiviert das Theme dc_theme und das Modul dc_community (ADR-0014/0015).
# Legt Inhaltstyp "Frage" mit Kommentartyp "Antwort" an und vergibt Berechtigungen.
# Voraussetzung: Drupal installiert, `docker compose up -d` läuft. Nicht im Lauf getestet
# (nur die Kernel-Tests decken Theme und Logik ab) – siehe README "Offen".
set -euo pipefail
cd "$(dirname "$0")/.."
D="docker compose exec -T php vendor/bin/drush"
$D en comment sdc votingapi dc_community dc_profile dc_faq -y
$D theme:install dc_theme -y
$D config:set system.theme default dc_theme -y
$D php:eval '
  use Drupal\node\Entity\NodeType;
  use Drupal\comment\Entity\CommentType;
  if (!NodeType::load("question")) { NodeType::create(["type" => "question", "name" => "Frage"])->save(); }
  if (!CommentType::load("answer")) {
    CommentType::create(["id" => "answer", "label" => "Antwort", "target_entity_type_id" => "node"])->save();
  }
  if (!\Drupal\field\Entity\FieldStorageConfig::loadByName("node", "comments")) {
    \Drupal\field\Entity\FieldStorageConfig::create(["field_name" => "comments", "entity_type" => "node",
      "type" => "comment", "settings" => ["comment_type" => "answer"]])->save();
  }
  if (!\Drupal\field\Entity\FieldConfig::loadByName("node", "question", "comments")) {
    \Drupal\field\Entity\FieldConfig::create(["field_name" => "comments", "entity_type" => "node",
      "bundle" => "question", "label" => "Antworten",
      "default_value" => [["status" => 2]]])->save();
  }
  user_role_grant_permissions("authenticated", ["vote on answers", "accept answers", "post comments",
    "access comments", "create question content", "access content"]);
  user_role_grant_permissions("anonymous", ["access comments", "access content"]);
  echo "Community eingerichtet\n";'
$D cr
