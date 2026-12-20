<?php

declare(strict_types=1);

namespace Drupal\dc_messenger;

use Drupal\Core\Site\Settings;
use Drupal\Core\Url;

/**
 * Öffentliche Adresse aus fester Basis, da Cron und Drush keinen Host kennen.
 */
final class PublicUrl {

  public static function of(Url $url): string {
    $base = rtrim((string) Settings::get('dc_public_base_url', ''), '/');
    return $base === '' ? $url->setAbsolute()->toString() : $base . $url->setAbsolute(FALSE)->toString();
  }

}
