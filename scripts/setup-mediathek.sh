#!/usr/bin/env bash
# Medienbibliothek einschalten und vorhandene Bilder einlesen (ADR-0080).
# Wendet das Core-Rezept "Image media type" an (Module media, media_library, Medientyp "Image", Ansichten),
# vergibt Rechte und liest die Bilder aus dem öffentlichen Dateiverzeichnis ein. Mehrfach ausführbar.
set -euo pipefail
cd "$(dirname "$0")/.."
D="docker compose exec -T php vendor/bin/drush"
docker compose exec -T php php web/core/scripts/dr recipe /opt/drupal/web/core/recipes/image_media_type
# Jeder darf Medien sehen (Bilder in Beiträgen); anlegen und verwalten nur die Redaktionsrollen.
$D ev '
foreach (["anonymous", "authenticated"] as $id) { \Drupal\user\Entity\Role::load($id)?->grantPermission("view media")->save(); }
foreach (["news_editor", "page_editor", "faq_editor", "usergroup_editor", "moderator"] as $id) {
  \Drupal\user\Entity\Role::load($id)?->grantPermission("access media overview")->grantPermission("create image media")
    ->grantPermission("edit own image media")->grantPermission("delete own image media")->grantPermission("view own unpublished media")->save();
}'
# Lightbox (Colorbox): Bild im Medium öffnet sich beim Anklicken groß über der Seite. Die Bibliothek liegt lokal in
# web/libraries/colorbox (Composer, Paket turbojettechnologies/colorbox), es wird nichts von fremden Servern geladen.
$D en colorbox -y
$D ev '
$anzeige = \Drupal\Core\Entity\Entity\EntityViewDisplay::load("media.image.default");
if ($anzeige) {
  $anzeige->setComponent("field_media_image", [
    "type" => "colorbox", "label" => "visually_hidden", "weight" => 1,
    "settings" => ["colorbox_node_style" => "large", "colorbox_node_style_first" => "", "colorbox_image_style" => "", "colorbox_gallery" => "post", "colorbox_gallery_custom" => "", "colorbox_caption" => "alt", "colorbox_caption_custom" => ""],
  ])->save();
}'
# Mobil optimierte Bilder und Einbetten im Editor (Modul dc_mediathek): vier Breiten als WebP, srcset/sizes, Lightbox
# mit dem großen Bild, Knopf "Medien" statt direktem Upload im Editor der Neuigkeiten. Muss nach dem Anzeigemodus oben laufen.
$D en dc_mediathek -y
# Keine eigene Seite je Medium (/media/ID): nur die Datei wird eingebunden.
$D config:set media.settings standalone_url 0 -y
docker compose exec -T php sh -c 'cat > /tmp/mediathek-einlesen.php' < scripts/mediathek-einlesen.php
$D php:script /tmp/mediathek-einlesen.php
# Eingefügte Bilder in Neuigkeiten auf Medien umstellen (dann gelten Bildstile und Anzeigewahl).
docker compose exec -T php sh -c 'cat > /tmp/mediathek-umstellen.php' < scripts/mediathek-umstellen.php
$D php:script /tmp/mediathek-umstellen.php
$D cr
