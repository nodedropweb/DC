<?php

declare(strict_types=1);

namespace Drupal\dc_look\PageCache;

use Drupal\Core\PageCache\RequestPolicyInterface;
use Drupal\dc_look\Theme\ChosenTheme;
use Symfony\Component\HttpFoundation\Request;

/**
 * Der Seiten-Cache für Gäste kennt nur die URL, nicht das gewählte Theme.
 */
final class DenyChosenTheme implements RequestPolicyInterface {

  public function check(Request $request) {
    return $request->cookies->has(ChosenTheme::COOKIE) ? static::DENY : NULL;
  }

}
