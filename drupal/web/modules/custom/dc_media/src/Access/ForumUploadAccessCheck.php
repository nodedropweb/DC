<?php

declare(strict_types=1);

namespace Drupal\dc_media\Access;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Routing\Access\AccessInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\dc_media\ForumUploadPolicy;

/**
 * Sperrt den Bild-Upload der Forenformate für Mitglieder ohne das Abzeichen „Mitglied“ (ADR-0082). Andere Formate bleiben unberührt.
 */
final class ForumUploadAccessCheck implements AccessInterface {

  public function __construct(private readonly ForumUploadPolicy $policy) {}

  public function access(RouteMatchInterface $route_match, AccountInterface $account): AccessResultInterface {
    $editor = (string) $route_match->getRawParameter('editor');
    if (!$this->policy->appliesTo($editor)) {
      return AccessResult::allowed();
    }
    // Das Abzeichen ändert sich außerhalb des Caches der Zugriffsergebnisse: nicht zwischenspeichern.
    return AccessResult::allowedIf($this->policy->allowed($account))->setCacheMaxAge(0);
  }

}
