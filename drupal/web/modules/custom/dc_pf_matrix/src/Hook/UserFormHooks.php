<?php

declare(strict_types=1);

namespace Drupal\dc_pf_matrix\Hook;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Url;
use Drupal\dc_pf_matrix\MatrixBot;

/**
 * Opt-in-Schalter im eigenen Benutzerprofil (standardmäßig aus).
 */
final class UserFormHooks {

  public function __construct(private readonly MatrixBot $bot) {}

  #[Hook('form_user_form_alter')]
  public function userFormAlter(array &$form, FormStateInterface $form_state): void {
    $account = $form_state->getFormObject()->getEntity();
    if ($account->isNew() || (int) \Drupal::currentUser()->id() !== (int) $account->id()) {
      return;
    }
    $form['dc_pf_matrix'] = [
      '#type' => 'details',
      '#title' => t('Matrix-Benachrichtigungen'),
      '#open' => TRUE,
      '#weight' => 90,
      'dc_pf_matrix_enabled' => [
        '#type' => 'checkbox',
        '#title' => t('Neue Antworten per Matrix-Direktnachricht erhalten'),
        '#description' => t('Standardmäßig aus. Wir senden eine private Nachricht an dein Matrix-Konto; gespeichert wird nur die Raum-ID. Öffne dafür einmal den Chat. Abschalten jederzeit möglich.'),
        '#default_value' => (int) $this->bot->isEnabledFor($account),
      ],
      'chat' => self::chat(),
    ];
    $form['actions']['submit']['#submit'][] = [static::class, 'submit'];
  }

  /**
   * Knopf zur eigenen Chat-Oberfläche (ADR-0064); ohne CHAT_HOST erscheint nichts.
   *
   * @return array<string,mixed>
   */
  private static function chat(): array {
    $host = (string) getenv('CHAT_HOST');
    if ($host === '') {
      return [];
    }
    return [
      '#type' => 'container',
      'link' => [
        '#type' => 'link',
        '#title' => t('Chat öffnen'),
        '#url' => Url::fromUri('https://' . $host . '/'),
        '#attributes' => ['class' => ['button'], 'target' => '_blank', 'rel' => 'noopener'],
      ],
      'hint' => ['#type' => 'html_tag', '#tag' => 'p', '#value' => t('Du wirst mit deinem Drupal-Center-Konto angemeldet. Nimm dort die Einladung von „dcbot“ an.')],
    ];
  }

  public static function submit(array $form, FormStateInterface $form_state): void {
    $uid = (int) $form_state->getFormObject()->getEntity()->id();
    \Drupal::service('dc_pf_matrix.bot')->setEnabledFor($uid, (bool) $form_state->getValue('dc_pf_matrix_enabled'));
  }

}
