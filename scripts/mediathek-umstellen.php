<?php

/**
 * @file
 * Stellt eingefügte Bilder (<img>) in Neuigkeiten auf Medien aus der Mediathek um (ADR-0080).
 *
 * Aufruf: drush php:script scripts/mediathek-umstellen.php
 *
 * Nur Bilder aus dem eigenen Dateiverzeichnis (public://). Jedes Bild bekommt ein Medium (ein vorhandenes, sonst ein neues
 * mit dem Alternativtext des Bildes) und wird als <drupal-media> eingebettet. Die Anzeige richtet sich nach der Breite:
 * ab 600 Pixel "ganze Breite", ab 300 "mittel", darunter "klein". Bildunterschriften (data-caption) bleiben erhalten.
 * Mehrfach ausführbar: Was schon Medium ist, wird nicht angefasst.
 */

use Drupal\file\Entity\File;
use Drupal\media\Entity\Media;
use Drupal\node\Entity\Node;

$files = \Drupal::entityTypeManager()->getStorage('file');
$medien = [];
$medium_fuer = function (File $file, string $alt) use (&$medien): ?Media {
  $uri = $file->getFileUri();
  if (isset($medien[$uri])) {
    return $medien[$uri];
  }
  $ids = \Drupal::entityQuery('media')->accessCheck(FALSE)->condition('bundle', 'image')->condition('field_media_image.target_id', $file->id())->execute();
  if ($ids) {
    return $medien[$uri] = Media::load(reset($ids));
  }
  if (!str_starts_with($uri, 'public://')) {
    return NULL;
  }
  $medium = Media::create([
    'bundle' => 'image',
    'name' => basename($uri),
    'uid' => 1,
    'status' => 1,
    'field_media_image' => ['target_id' => $file->id(), 'alt' => $alt !== '' ? $alt : basename($uri)],
  ]);
  $medium->save();
  return $medien[$uri] = $medium;
};

$geaendert = 0;
foreach (\Drupal::entityQuery('node')->accessCheck(FALSE)->condition('type', 'news')->execute() as $nid) {
  $node = Node::load($nid);
  $text = $node->get('field_news_body')->value ?? '';
  if (!str_contains($text, '<img')) {
    continue;
  }
  $neu = preg_replace_callback('/<img\b[^>]*>/i', function (array $treffer) use ($files, $medium_fuer): string {
    $tag = $treffer[0];
    $attr = static fn (string $name): string => preg_match('/\s' . $name . '="([^"]*)"/i', $tag, $m) ? html_entity_decode($m[1]) : '';
    $src = $attr('src');
    if (!str_starts_with($src, '/sites/default/files/')) {
      return $tag;
    }
    $file = NULL;
    if ($attr('data-entity-uuid') !== '') {
      $file = $files->loadByProperties(['uuid' => $attr('data-entity-uuid')]);
      $file = $file ? reset($file) : NULL;
    }
    $file ??= (($found = $files->loadByProperties(['uri' => 'public://' . substr($src, strlen('/sites/default/files/'))])) ? reset($found) : NULL);
    if (!$file instanceof File) {
      return $tag;
    }
    $alt = $attr('alt');
    $medium = $medium_fuer($file, $alt);
    if (!$medium) {
      return $tag;
    }
    $breite = (int) $attr('width');
    $modus = $breite >= 600 || $breite === 0 ? 'inhalt' : ($breite >= 300 ? 'inhalt_mittel' : 'inhalt_klein');
    $teile = ['data-entity-type="media"', 'data-entity-uuid="' . $medium->uuid() . '"', 'data-view-mode="' . $modus . '"'];
    if ($attr('data-caption') !== '') {
      $teile[] = 'data-caption="' . htmlspecialchars($attr('data-caption'), ENT_QUOTES) . '"';
    }
    if ($alt !== '') {
      $teile[] = 'alt="' . htmlspecialchars($alt, ENT_QUOTES) . '"';
    }
    return '<drupal-media ' . implode(' ', $teile) . '></drupal-media>';
  }, $text);
  if ($neu !== $text) {
    $node->set('field_news_body', ['value' => $neu, 'format' => $node->get('field_news_body')->format]);
    $node->save();
    $geaendert++;
    echo "Neuigkeit $nid umgestellt\n";
  }
}
echo "$geaendert Neuigkeiten umgestellt.\n";
