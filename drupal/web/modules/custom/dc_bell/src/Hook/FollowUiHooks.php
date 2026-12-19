<?php

declare(strict_types=1);

namespace Drupal\dc_bell\Hook;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Url;
use Drupal\dc_bell\QuestionFollow;
use Drupal\taxonomy\TermInterface;

/**
 * Bedienung: „Kategorie folgen“ auf der Kategorie-Seite und „Alle neuen Fragen melden“ im eigenen Profil.
 */
final class FollowUiHooks {

  public function __construct(
    private readonly QuestionFollow $follow,
    private readonly AccountProxyInterface $currentUser,
  ) {}

  #[Hook('dc_forum_category_page_alter')]
  public function categoryPage(array &$build, TermInterface $term): void {
    $build['#cache']['contexts'][] = 'user';
    if (!$this->currentUser->isAuthenticated()) {
      return;
    }
    $following = $this->follow->isFollowingCategory((int) $this->currentUser->id(), (int) $term->id());
    $build['dc_follow'] = [
      '#type' => 'link',
      '#title' => $following ? t('Kategorie nicht mehr folgen') : t('Dieser Kategorie folgen'),
      '#url' => Url::fromRoute('dc_bell.follow', ['taxonomy_term' => $term->id()]),
      '#attributes' => ['class' => ['button', 'dc-follow'], 'rel' => 'nofollow'],
      '#weight' => -5,
    ];
    $build['dc_follow_note'] = [
      '#markup' => '<p class="dc-follow__note">' . t('Folgst du einer Kategorie, melden wir dir neue Fragen darin in der Glocke (und per Matrix, wenn du das eingerichtet hast).') . '</p>',
      '#weight' => -4,
    ];
  }

  #[Hook('form_user_form_alter')]
  public function userForm(array &$form, FormStateInterface $form_state): void {
    $account = $form_state->getFormObject()->getEntity();
    if ($account->isNew() || (int) $this->currentUser->id() !== (int) $account->id()) {
      return;
    }
    $form['dc_bell'] = [
      '#type' => 'details',
      '#title' => t('Neue Fragen melden'),
      '#open' => FALSE,
      '#weight' => 88,
      'dc_bell_all_questions' => [
        '#type' => 'checkbox',
        '#title' => t('Alle neuen Fragen in der Glocke melden'),
        '#description' => t('Standardmäßig aus. Sonst bekommst du nur Meldungen zu Kategorien, denen du folgst (auf der Seite der Kategorie). Gespeichert wird nur dieser Schalter.'),
        '#default_value' => (int) $this->follow->wantsAll((int) $account->id()),
      ],
    ];
    $form['actions']['submit']['#submit'][] = [static::class, 'userFormSubmit'];
  }

  public static function userFormSubmit(array $form, FormStateInterface $form_state): void {
    $uid = (int) $form_state->getFormObject()->getEntity()->id();
    \Drupal::service('dc_bell.follow')->setAll($uid, (bool) $form_state->getValue('dc_bell_all_questions'));
  }

}
