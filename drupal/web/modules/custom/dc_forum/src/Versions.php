<?php

declare(strict_types=1);

namespace Drupal\dc_forum;

use Drupal\field\Entity\FieldStorageConfig;

/**
 * Drupal-Versionen aus den erlaubten Werten des Feldes field_drupal_version.
 *
 * Die Liste wird in der Feldkonfiguration gepflegt (neue Version = ein Eintrag
 * dort), nicht im Code.
 */
class Versions {

  public const FIELD = 'field_drupal_version';

  /**
   * @return array<string,string>
   *   Schlüssel => Beschriftung, in Konfigurationsreihenfolge.
   */
  public function all(): array {
    $storage = FieldStorageConfig::loadByName('node', self::FIELD);
    if (!$storage) {
      return [];
    }
    $out = [];
    foreach ((array) $storage->getSetting('allowed_values') as $key => $item) {
      if (is_array($item) && isset($item['value'])) {
        $out[(string) $item['value']] = (string) ($item['label'] ?? $item['value']);
      }
      else {
        $out[(string) $key] = (string) $item;
      }
    }
    return $out;
  }

  public function label(string $key): string {
    return $this->all()[$key] ?? '';
  }

  public function isValid(string $key): bool {
    return $key !== '' && array_key_exists($key, $this->all());
  }

}
