#!/usr/bin/env bash
# Richtet drei Verwaltungsseiten ein (idempotent, ADR-0070):
#   - "Inhalt" (/admin/content) als View mit Filtern für Titel, Inhaltstyp, Autor und Status.
#   - Type Tray: "Inhalte hinzufügen" (/node/add) mit gruppierten Inhaltstypen.
#   - Project Store: "Erweitern" (/admin/modules) im Look des Stores, dazu /admin/modules/store.
# Voraussetzung: Drupal installiert, `docker compose up -d` läuft, `composer install` hat drupal/type_tray
# und drupal/project_store geholt. Ein erneuter Lauf setzt die unten genannten Werte wieder ein.
# Datenschutz: Bewertungen sind aus, Installieren aus der Oberfläche ist aus. Die Suche beim Hub ist an,
# weil die Filter des Stores ohne sie nicht funktionieren.
set -euo pipefail
D="docker exec -w /opt/drupal dc-php-1 vendor/bin/drush"
$D en type_tray project_store views -y
$D php:eval '
\Drupal::configFactory()->getEditable("type_tray.settings")
  ->set("categories", [
    "wissen" => "Fragen und Wissen",
    "community" => "Community",
    "redaktion" => "Redaktion und Seiten",
  ])
  ->set("fallback_label", "Sonstiges")
  ->set("text_format", "plain_text")
  ->save();

// Inhaltstyp => [Kategorie, Reihenfolge, Kurzbeschreibung für die Listenansicht].
$types = [
  "question" => ["wissen", 0, "Du kommst nicht weiter? Beschreibe dein Problem, die Community antwortet."],
  "guide" => ["wissen", 1, "Du hast etwas herausgefunden, das anderen hilft? Halte es als Tipp oder Anleitung fest."],
  "faq" => ["wissen", 2, "Für Fragen, die immer wieder kommen: kurze, gepflegte Antwort für die FAQ-Seite."],
  "event" => ["community", 0, "Trage ein Treffen, eine Konferenz, einen Sprint oder eine Schulung mit Termin und Ort ein."],
  "usergroup" => ["community", 1, "Stelle eine regionale Drupal-Gruppe mit Treffpunkt und Kontakt vor."],
  "tender" => ["community", 2, "Du suchst Unterstützung für ein Drupal-Projekt? Beschreibe Auftrag und Rahmen."],
  "news" => ["redaktion", 0, "Ankündigung oder Artikel der Redaktion für die Startseite."],
  "static_page" => ["redaktion", 1, "Dauerhafte Seite wie Impressum, Datenschutz oder Kontakt für die Fußzeile."],
];
foreach ($types as $id => [$category, $weight, $text]) {
  if ($type = \Drupal\node\Entity\NodeType::load($id)) {
    $type->setThirdPartySetting("type_tray", "type_category", $category);
    $type->setThirdPartySetting("type_tray", "type_weight", $weight);
    $type->setThirdPartySetting("type_tray", "type_description", $text);
    $type->setThirdPartySetting("type_tray", "type_icon", "/themes/custom/dc_theme/images/types/$id.svg");
    // Ohne Verweis auf die Inhaltsliste: Mitglieder dürfen sie nicht öffnen.
    $type->setThirdPartySetting("type_tray", "existing_nodes_link_text", "");
    $type->save();
  }
}

// Seite "Inhalt" (/admin/content): die View des Kerns mit Filtern für Titel, Inhaltstyp, Autor und Status.
$storage = \Drupal::entityTypeManager()->getStorage("view");
if (!$storage->load("content")) {
  $file = \Drupal::service("extension.list.module")->getPath("node") . "/config/optional/views.view.content.yml";
  $data = \Drupal\Component\Serialization\Yaml::decode(file_get_contents($file));
  $data["label"] = "Inhalt";
  $o = &$data["display"]["default"]["display_options"];
  $o["title"] = "Inhalt";
  foreach (["title" => "Titel", "type" => "Inhaltstyp", "name" => "Autor", "status" => "Status", "changed" => "Geändert", "operations" => "Aktionen"] as $id => $label) {
    $o["fields"][$id]["label"] = $label;
  }
  $o["fields"]["status"]["settings"]["format_custom_true"] = "Veröffentlicht";
  $o["fields"]["status"]["settings"]["format_custom_false"] = "Unveröffentlicht";
  // Einsprachige Seite: Spalte und Filter "Sprache" wären immer "Deutsch".
  unset($o["fields"]["langcode"], $o["filters"]["langcode"]);
  $o["filters"]["title"]["expose"]["label"] = "Titel";
  $o["filters"]["type"]["expose"]["label"] = "Inhaltstyp";
  $o["filters"]["status"]["group_info"]["label"] = "Status";
  $o["filters"]["status"]["group_info"]["group_items"][1]["title"] = "Veröffentlicht";
  $o["filters"]["status"]["group_info"]["group_items"][2]["title"] = "Unveröffentlicht";
  $o["exposed_form"]["options"]["submit_button"] = "Filtern";
  $o["exposed_form"]["options"]["reset_button_label"] = "Zurücksetzen";
  $o["empty"]["area_text_custom"]["content"] = "Keine Inhalte gefunden.";
  $data["display"]["page_1"]["display_options"]["menu"]["title"] = "Inhalt";
  $data["display"]["page_1"]["display_options"]["tab_options"]["title"] = "Inhalt";
  unset($o);
  $storage->create($data)->save();
}
$content = $storage->load("content");
$display = &$content->getDisplay("default");
if (!isset($display["display_options"]["filters"]["uid"])) {
  $display["display_options"]["filters"]["uid"] = [
    "id" => "uid",
    "table" => "node_field_data",
    "field" => "uid",
    "entity_type" => "node",
    "entity_field" => "uid",
    "plugin_id" => "user_name",
    "operator" => "in",
    "value" => [],
    "group" => 1,
    "exposed" => TRUE,
    "expose" => ["operator_id" => "uid_op", "operator" => "uid_op", "identifier" => "author", "label" => "Autor"],
  ];
  $content->save();
}

\Drupal::configFactory()->getEditable("project_store.settings")
  // Die Seiten "Erweitern" und "Deinstallieren" im Look des Stores.
  ->set("style_extend_pages", TRUE)
  // Deutsche Modultexte vom Hub (gesendet werden Modulnamen und Sprachcode).
  ->set("use_hub_translations", TRUE)
  // Ohne die Hub-Suche zeigt die Startseite des Stores nur eine Fehlermeldung.
  ->set("use_hub_search", TRUE)
  ->set("ratings_enabled", FALSE)
  // Code kommt ausschließlich über composer.json/composer.lock ins Release (ADR-0038).
  ->set("allow_ui_install", FALSE)
  ->set("confirm_password", TRUE)
  ->set("setup_done", TRUE)
  ->save();

// Deutsche Texte: unsere aus dc_de und die mitgelieferten des Stores (offline).
\Drupal::moduleHandler()->loadInclude("dc_de", "install");
dc_de_import_translations();
dc_de_import_file(\Drupal::service("extension.list.module")->getPath("project_store") . "/translations/de.po", FALSE);
_locale_refresh_translations(["de"]);
'
$D cr
echo "Fertig: /node/add (Type Tray), /admin/content (Filter) und /admin/modules (Project Store)."
