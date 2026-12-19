<?php

declare(strict_types=1);

namespace Drupal\dc_bell\Hook;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\dc_bell\Bell;

/**
 * Hält die Kopfzeile aktuell, wenn Danse eine Benachrichtigung anlegt oder ändert.
 */
final class BellHooks {

  #[Hook('danse_notification_insert')]
  public function inserted(EntityInterface $notification): void {
    $this->invalidate($notification);
  }

  #[Hook('danse_notification_update')]
  public function updated(EntityInterface $notification): void {
    $this->invalidate($notification);
  }

  #[Hook('danse_notification_delete')]
  public function deleted(EntityInterface $notification): void {
    $this->invalidate($notification);
  }

  private function invalidate(EntityInterface $notification): void {
    $uid = (int) ($notification->get('uid')->target_id ?? 0);
    if ($uid > 0) {
      Cache::invalidateTags([Bell::cacheTag($uid)]);
    }
  }

}
