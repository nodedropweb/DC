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
   * Kleinste Hauptversion, die noch Sicherheitsupdates bekommt (ADR-0040).
   *
   * Drupal 10 ist seit dem 11. Dezember 2026 am Ende. Wird Drupal 11 eingestellt
   * (Anfang Dezember 2028), hier auf 12 setzen; ältere Einträge bleiben als Altbestand sichtbar.
   */
  public const MIN_SUPPORTED = 11;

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

  /**
   * Nur die Versionen, die zur Auswahl und zum Filtern angeboten werden.
   *
   * @return array<string,string>
   */
  public function supported(): array {
    return array_filter($this->all(), fn (string $label, $key): bool => $this->isSupported((string) $key), ARRAY_FILTER_USE_BOTH);
  }

  /**
   * Ist das eine noch unterstützte Hauptversion (zum Beispiel 11 oder 12)?
   */
  public function isSupported(string $key): bool {
    return ctype_digit($key) && (int) $key >= self::MIN_SUPPORTED && array_key_exists($key, $this->all());
  }

  public function label(string $key): string {
    return $this->all()[$key] ?? '';
  }

  public function isValid(string $key): bool {
    return $key !== '' && array_key_exists($key, $this->all());
  }

}
