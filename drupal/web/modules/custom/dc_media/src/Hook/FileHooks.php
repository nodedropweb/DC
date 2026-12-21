<?php

declare(strict_types=1);

namespace Drupal\dc_media\Hook;

use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\dc_media\MetadataCleaner;
use Drupal\file\FileInterface;

/**
 * Entfernt Metadaten aus jedem neu gespeicherten JPEG und PNG (ADR-0080, Privacy by Design).
 *
 * Gilt für lokale Dateien (public://, private://) und für Dateien im Objektspeicher (s3://, ADR-0081).
 */
final class FileHooks {

  public function __construct(private readonly FileSystemInterface $fileSystem) {}

  #[Hook('file_presave')]
  public function presave(FileInterface $file): void {
    if (!$file->isNew() || !in_array($file->getMimeType(), ['image/jpeg', 'image/png'], TRUE)) {
      return;
    }
    $uri = $file->getFileUri();
    // Lokale Dateien über den echten Pfad, alles andere (Objektspeicher) über die Adresse des Stream-Wrappers.
    $path = $this->fileSystem->realpath($uri) ?: $uri;
    $size = (new MetadataCleaner())->clean($path, $file->getMimeType());
    if ($size !== NULL) {
      clearstatcache(TRUE, $path);
      $file->setSize($size);
    }
  }

}
