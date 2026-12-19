<?php

declare(strict_types=1);

namespace Drupal\dc_forum\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\dc_forum\Versions;

/**
 * Im Formular nur noch unterstützte Drupal-Versionen zur Auswahl (ADR-0040).
 *
 * Ältere Einträge bleiben als gültige Werte erhalten, damit bestehende Fragen
 * unverändert angezeigt und bearbeitet werden können; neu gewählt werden können sie nicht.
 */
final class VersionHooks {

  public function __construct(private readonly Versions $versions) {}

  /**
   * @param array<string,mixed> $options
   * @param array<string,mixed> $context
   */
  #[Hook('options_list_alter')]
  public function optionsListAlter(array &$options, array $context): void {
    $field = $context['fieldDefinition'] ?? NULL;
    if (!$field || $field->getName() !== Versions::FIELD) {
      return;
    }
    $entity = $context['entity'] ?? NULL;
    $current = ($entity && $entity->hasField(Versions::FIELD)) ? (string) $entity->get(Versions::FIELD)->value : '';
    $known = $this->versions->all();
    foreach (array_keys($options) as $key) {
      $key = (string) $key;
      if (isset($known[$key]) && !$this->versions->isSupported($key) && $key !== $current) {
        unset($options[$key]);
      }
    }
  }

}
