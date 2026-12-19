<?php

declare(strict_types=1);

namespace Drupal\dc_events\Hook;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\State\StateInterface;
use Drupal\dc_events\Drupical;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Formularprüfung der Veranstaltungen (ADR-0048).
 */
final class EventHooks {

  public function __construct(private readonly Drupical $drupical, private readonly StateInterface $state, private readonly ConfigFactoryInterface $configFactory) {}

  /**
   * Holt täglich die deutschen Termine von Drupical (abschaltbar in dc_events.settings).
   */
  #[Hook('cron')]
  public function cron(): void {
    if (!$this->configFactory->get('dc_events.settings')->get('drupical_import')) {
      return;
    }
    $now = time();
    if ($now - (int) $this->state->get('dc_events.drupical_last', 0) < 86400) {
      return;
    }
    $this->state->set('dc_events.drupical_last', $now);
    $this->drupical->import($now);
  }

  /**
   * Ort und Link erscheinen je nach Format und werden dann Pflicht.
   *
   * @param array<string,mixed> $form
   */
  #[Hook('form_alter')]
  public function formAlter(array &$form, FormStateInterface $form_state, string $form_id): void {
    if (!in_array($form_id, ['node_event_form', 'node_event_edit_form'], TRUE) || !isset($form['field_event_place'])) {
      return;
    }
    $form['field_event_place']['#states'] = ['invisible' => [':input[name="field_event_format"]' => ['value' => 'online']]];
    $form['#validate'][] = [self::class, 'validatePlaceAndLink'];
  }

  /**
   * Vor Ort braucht einen Ort, online braucht einen Link.
   *
   * @param array<string,mixed> $form
   */
  public static function validatePlaceAndLink(array &$form, FormStateInterface $form_state): void {
    $value = static function (string $name) use ($form_state): string {
      $v = $form_state->getValue($name);
      while (is_array($v)) {
        $v = $v['value'] ?? $v['uri'] ?? reset($v);
      }
      return trim((string) $v);
    };
    $format = $value('field_event_format');
    if (in_array($format, ['onsite', 'hybrid'], TRUE) && $value('field_event_place') === '') {
      $form_state->setErrorByName('field_event_place', t('Bitte geben Sie den Ort an.'));
    }
    if (in_array($format, ['online', 'hybrid'], TRUE) && $value('field_event_url') === '') {
      $form_state->setErrorByName('field_event_url', t('Bitte geben Sie den Link zum Beitritt oder zur Anmeldung an.'));
    }
  }

}
