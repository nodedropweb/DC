<?php

declare(strict_types=1);

namespace Drupal\dc_tours\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\AdminContext;

/**
 * Rundgänge in der Administration im Aussehen des Admin-Themes (ADR-0083).
 *
 * Auf der öffentlichen Seite übernimmt das Theme dc_theme das Aussehen (libraries-extend); das Admin-Theme
 * ist ein Core-Theme und lässt sich nicht erweitern, deshalb hängt das Modul sein Stylesheet selbst an.
 */
final class AdminHooks {

  public function __construct(private readonly AdminContext $adminContext) {}

  /**
   * @param array<string, mixed> $attachments
   */
  #[Hook('page_attachments')]
  public function attachments(array &$attachments): void {
    if ($this->adminContext->isAdminRoute()) {
      $attachments['#attached']['library'][] = 'dc_tours/admin';
    }
  }

}
