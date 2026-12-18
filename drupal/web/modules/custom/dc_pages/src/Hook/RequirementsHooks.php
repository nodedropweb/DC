<?php

declare(strict_types=1);

namespace Drupal\dc_pages\Hook;

use Drupal\Core\Extension\Requirement\RequirementSeverity;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Statusseite (/admin/reports/status): offene Punkte der festen Seiten.
 */
final class RequirementsHooks {

  use StringTranslationTrait;

  #[Hook('runtime_requirements')]
  public function runtime(): array {
    $open = \Drupal::service('dc_pages.open_items')->all();
    $lines = array_map(static fn (array $i) => $i['title'] . ': ' . $i['reason'], $open);
    return ['dc_pages_open' => [
      'title' => $this->t('Feste Seiten (Impressum, Datenschutz …)'),
      'value' => $open ? $this->t('@count offene Punkte vor dem Livegang', ['@count' => count($open)]) : $this->t('Vollständig'),
      'description' => $open ? implode('; ', $lines) : '',
      'severity' => $open ? RequirementSeverity::Warning : RequirementSeverity::OK,
    ]];
  }

}
