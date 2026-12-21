<?php

/**
 * @file
 * Bild-Upload im Editor des Forums (Fragen und Antworten) einschalten; die Dateien liegen im Objektspeicher (ADR-0081).
 *
 * Aufruf: drush php:script scripts/objektspeicher-forum.php (läuft in setup-objektspeicher.sh mit). Mehrfach ausführbar.
 */

use Drupal\editor\Entity\Editor;
use Drupal\filter\Entity\FilterFormat;

$format = FilterFormat::load('forum_html');
$editor = Editor::load('forum_html');
if (!$format || !$editor) {
  echo "Textformat forum_html fehlt.\n";
  return;
}

// 1. Erlaubte Tags: Bilder mit Verweis auf die Datei (Dateiverweis-Filter ersetzt die Adresse bei der Ausgabe).
$html = (string) $format->filters('filter_html')->settings['allowed_html'];
if (!str_contains($html, '<img')) {
  $format->setFilterConfig('filter_html', ['status' => TRUE, 'weight' => -10, 'settings' => [
    'allowed_html' => $html . ' <img src alt width height data-entity-uuid data-entity-type>',
    'filter_html_help' => TRUE,
    'filter_html_nofollow' => TRUE,
  ]]);
}
$format->setFilterConfig('editor_file_reference', ['status' => TRUE, 'weight' => 11, 'settings' => []]);
// Hochgeladene Bilder mobil optimiert ausgeben (srcset, WebP, Nachladen beim Scrollen), Filter aus dc_mediathek.
$format->setFilterConfig('dc_mediathek_responsive_image', ['status' => TRUE, 'weight' => 12, 'settings' => []]);
$format->save();

// 2. Knopf und Ziel des Uploads: Schema s3, Unterordner forum, höchstens 5 MB und 4000 Pixel.
$settings = $editor->getSettings();
$items = $settings['toolbar']['items'] ?? [];
if (!in_array('drupalInsertImage', $items, TRUE)) {
  $at = array_search('dcImage', $items, TRUE);
  array_splice($items, $at === FALSE ? count($items) : $at + 1, 0, ['drupalInsertImage']);
}
$settings['toolbar']['items'] = array_values($items);
$editor->setSettings($settings);
$editor->setImageUploadSettings([
  'status' => TRUE,
  'scheme' => 's3',
  'directory' => 'forum',
  'max_size' => '5 MB',
  'max_dimensions' => ['width' => 4000, 'height' => 4000],
]);
$editor->save();
echo "Forum: Bild-Upload nach s3://forum eingeschaltet.\n";
