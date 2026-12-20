<?php

declare(strict_types=1);

namespace Drupal\dc_profile\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Image\ImageFactory;
use Drupal\user\UserInterface;

/**
 * Profilbilder ohne Aufnahmedaten speichern (ADR-0076).
 */
final class PictureHooks {

  public function __construct(private readonly ImageFactory $images) {}

  /**
   * Kodiert ein neues Profilbild neu. Damit verschwinden EXIF-Daten wie der Aufnahmeort.
   */
  #[Hook('user_presave')]
  public function cleanPicture(UserInterface $user): void {
    if (!$user->hasField('user_picture') || $user->get('user_picture')->isEmpty()) {
      return;
    }
    $file = $user->get('user_picture')->entity;
    $original = method_exists($user, 'getOriginal') ? $user->getOriginal() : ($user->original ?? NULL);
    if (!$file || ($original && $original->get('user_picture')->target_id === $file->id())) {
      return;
    }
    $uri = $file->getFileUri();
    // Die Drehung steht in den EXIF-Daten; vorher anwenden, sonst liegt das Handyfoto quer.
    $exif = $file->getMimeType() === 'image/jpeg' && function_exists('exif_read_data') ? @exif_read_data($uri) : FALSE;
    $image = $this->images->get($uri);
    if (!$image->isValid()) {
      return;
    }
    $degrees = [3 => 180, 6 => 90, 8 => 270][$exif['Orientation'] ?? 1] ?? 0;
    if ($degrees) {
      $image->rotate($degrees);
    }
    if ($image->save()) {
      clearstatcache(TRUE, $uri);
      $file->setSize((int) filesize($uri));
      $file->save();
    }
  }

}
