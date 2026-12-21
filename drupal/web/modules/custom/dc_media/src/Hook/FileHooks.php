<?php

declare(strict_types=1);

namespace Drupal\dc_media\Hook;

use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\dc_media\MetadataCleaner;
use Drupal\file\FileInterface;

/**
 * Entfernt Metadaten aus jedem neu gespeicherten JPEG und PNG (ADR-0080, Privacy by Design).
 */
final class FileHooks {

  public function __construct(private readonly FileSystemInterface $fileSystem) {}

  #[Hook('file_presave')]
  public function presave(FileInterface $file): void {
    if (!$file->isNew() || !in_array($file->getMimeType(), ['image/jpeg', 'image/png'], TRUE)) {
      return;
    }
    $path = $this->fileSystem->realpath($file->getFileUri());
    if ($path === FALSE) {
      return;
    }
    if ((new MetadataCleaner())->clean($path, $file->getMimeType())) {
      clearstatcache(TRUE, $path);
      $file->setSize((int) filesize($path));
    }
  }

}
