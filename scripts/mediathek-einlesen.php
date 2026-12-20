<?php

/**
 * Liest vorhandene Bilder aus dem öffentlichen Dateiverzeichnis in die Medienbibliothek ein (ADR-0080).
 *
 * Aufruf über scripts/setup-mediathek.sh. Läuft mehrfach ohne Schaden: Bilder, die schon ein Medium haben, werden übersprungen.
 * Alternativtext: aus dem Beitrag, in dem das Bild vorkommt (<img alt>), sonst aus dem Titel des Beitrags, sonst aus dem Dateinamen.
 */

use Drupal\file\FileInterface;
use Drupal\media\Entity\Media;
use Drupal\node\Entity\Node;

$etm = \Drupal::entityTypeManager();
$usage = \Drupal::service('file.usage');
$bild = ['image/png', 'image/jpeg', 'image/gif', 'image/webp'];

// Je Adresse (URI) genau eine Datei nehmen, bevorzugt die, die irgendwo benutzt wird.
$proUri = [];
foreach ($etm->getStorage('file')->loadMultiple() as $file) {
  /** @var \Drupal\file\FileInterface $file */
  if (!in_array($file->getMimeType(), $bild, TRUE) || !str_starts_with($file->getFileUri(), 'public://') || !is_file($file->getFileUri())) {
    continue;
  }
  $benutzt = $usage->listUsage($file) !== [];
  $uri = $file->getFileUri();
  if (!isset($proUri[$uri]) || ($benutzt && !$proUri[$uri]['benutzt'])) {
    $proUri[$uri] = ['file' => $file, 'benutzt' => $benutzt];
  }
}

// Schon eingelesen = es gibt ein Medium, dessen Datei dieselbe Adresse (URI) hat.
$vorhanden = [];
foreach ($etm->getStorage('media')->loadByProperties(['bundle' => 'image']) as $m) {
  $datei = $m->get('field_media_image')->entity;
  if ($datei) {
    $vorhanden[$datei->getFileUri()] = TRUE;
  }
}

$alt_aus_beitrag = function (FileInterface $file, ?Node $node): string {
  if ($node) {
    foreach ($node->getFields() as $feld) {
      if (!in_array($feld->getFieldDefinition()->getType(), ['text_long', 'text_with_summary'], TRUE)) {
        continue;
      }
      foreach ($feld as $item) {
        $dom = new DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8"?>' . (string) $item->value);
        foreach ($dom->getElementsByTagName('img') as $img) {
          if ($img->getAttribute('data-entity-uuid') === $file->uuid() || str_ends_with($img->getAttribute('src'), basename($file->getFileUri()))) {
            if (trim($img->getAttribute('alt')) !== '') {
              return trim($img->getAttribute('alt'));
            }
          }
        }
      }
    }
  }
  return '';
};

$neu = 0;
foreach ($proUri as $uri => $eintrag) {
  $file = $eintrag['file'];
  if (isset($vorhanden[$uri])) {
    continue;
  }
  $node = NULL;
  foreach ($usage->listUsage($file) as $typ => $ids) {
    if (isset($ids['node'])) {
      $node = Node::load((int) array_key_first($ids['node']));
      break;
    }
  }
  $name = pathinfo($uri, PATHINFO_FILENAME);
  $alt = $alt_aus_beitrag($file, $node);
  if ($alt === '' && $node) {
    $alt = ($node->bundle() === 'usergroup' ? 'Logo: ' : 'Bild zu: ') . $node->label();
  }
  if ($alt === '') {
    $alt = ucfirst(str_replace(['-', '_'], ' ', $name));
  }
  $file->setPermanent();
  $file->save();
  $media = Media::create([
    'bundle' => 'image',
    'name' => ucfirst(str_replace(['-', '_'], ' ', $name)),
    'uid' => 1,
    'status' => 1,
    'field_media_image' => ['target_id' => $file->id(), 'alt' => mb_substr($alt, 0, 512)],
  ]);
  $media->save();
  $neu++;
  echo "Medium angelegt: {$media->label()} ({$uri})\n";
}
echo "Fertig: $neu neu, " . count($vorhanden) . " schon vorhanden.\n";
