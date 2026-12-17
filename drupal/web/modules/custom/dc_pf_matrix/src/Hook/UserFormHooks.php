<?php

declare(strict_types=1);

namespace Drupal\dc_pf_matrix\Hook;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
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
        '#description' => t('Standardmäßig aus. Wir senden eine private Nachricht an dein Matrix-Konto; gespeichert wird nur die Raum-ID. Du musst dich einmal per Drupal-Login bei Matrix angemeldet haben. Abschalten jederzeit möglich.'),
        '#default_value' => (int) $this->bot->isEnabledFor($account),
      ],
    ];
    $form['actions']['submit']['#submit'][] = [static::class, 'submit'];
  }

  public static function submit(array $form, FormStateInterface $form_state): void {
    $uid = (int) $form_state->getFormObject()->getEntity()->id();
    \Drupal::service('dc_pf_matrix.bot')->setEnabledFor($uid, (bool) $form_state->getValue('dc_pf_matrix_enabled'));
  }

}
