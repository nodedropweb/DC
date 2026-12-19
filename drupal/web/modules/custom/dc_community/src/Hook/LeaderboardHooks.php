<?php

declare(strict_types=1);

namespace Drupal\dc_community\Hook;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\dc_community\Leaderboard;

/**
 * Schalter im eigenen Profil: nicht in der Bestenliste erscheinen.
 */
final class LeaderboardHooks {

  public function __construct(private readonly Leaderboard $leaderboard) {}

  #[Hook('form_user_form_alter')]
  public function userFormAlter(array &$form, FormStateInterface $form_state): void {
    $account = $form_state->getFormObject()->getEntity();
    if ($account->isNew() || (int) \Drupal::currentUser()->id() !== (int) $account->id()) {
      return;
    }
    $form['dc_leaderboard'] = [
      '#type' => 'details',
      '#title' => t('Bestenliste'),
      '#open' => TRUE,
      '#weight' => 89,
      'dc_leaderboard_hidden' => [
        '#type' => 'checkbox',
        '#title' => t('In der Bestenliste nicht anzeigen'),
        '#description' => t('Standardmäßig erscheinst du mit Name und Reputation in der öffentlichen Bestenliste. Mit diesem Haken bist du dort nicht mehr zu sehen. Deine Beiträge und dein Profil bleiben unverändert.'),
        '#default_value' => (int) $this->leaderboard->isHidden((int) $account->id()),
      ],
    ];
    $form['actions']['submit']['#submit'][] = [static::class, 'submit'];
  }

  public static function submit(array $form, FormStateInterface $form_state): void {
    $uid = (int) $form_state->getFormObject()->getEntity()->id();
    \Drupal::service('dc_community.leaderboard')->setHidden($uid, (bool) $form_state->getValue('dc_leaderboard_hidden'));
  }

}
