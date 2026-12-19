<?php

declare(strict_types=1);

namespace Drupal\dc_community\Hook;

use Drupal\Core\Entity\Display\EntityViewDisplayInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Url;
use Drupal\dc_community\Badge\BadgeEngine;
use Drupal\dc_community\Drupalorg\Projects;

/**
 * Mini-Profil am Autorennamen und der Block „Drupal.org“ im Profil (ADR-0051).
 */
final class CardHooks {

  public function __construct(private readonly Projects $projects) {}

  /**
   * Jeder Benutzername bekommt die Adresse seiner Karte; ein Skript im Theme lädt sie erst beim Überfahren.
   *
   * @param array<string,mixed> $variables
   */
  #[Hook('preprocess_username')]
  public function username(array &$variables): void {
    $account = $variables['account'] ?? NULL;
    if (!$account || !$account->id() || !\Drupal::currentUser()->hasPermission('access user profiles')) {
      return;
    }
    $variables['attributes']['data-dc-card'] = (string) $account->id();
    $variables['attributes']['data-dc-card-url'] = Url::fromRoute('dc_community.card', ['user' => $account->id()])->toString();
  }

  #[Hook('user_view')]
  public function userView(array &$build, EntityInterface $user, EntityViewDisplayInterface $display, string $view_mode): void {
    if ($view_mode !== 'full' || $user->isAnonymous()) {
      return;
    }
    $uid = (int) $user->id();
    $name = $this->projects->username($uid);
    $list = $this->projects->list($uid);
    if ($name === '' && !$list) {
      return;
    }
    $build['dc_drupalorg'] = [
      '#type' => 'component',
      '#component' => 'dc_theme:drupalorg-card',
      '#props' => [
        'username' => $name,
        'profile_url' => $name !== '' ? Projects::profileUrl($name) : '',
        'projects' => array_map(static fn (array $r): array => [
          'title' => $r['title'], 'url' => $r['url'], 'kind' => Projects::allKinds()[$r['kind']] ?? '', 'role' => Projects::ROLES[$r['role']] ?? '', 'verified' => (bool) $r['verified'],
        ], $list),
      ],
      '#weight' => -9,
      '#cache' => ['tags' => [BadgeEngine::userTag($uid), 'user:' . $uid]],
    ];
  }

  #[Hook('user_delete')]
  public function userDeleted(EntityInterface $account): void {
    $this->projects->deleteForUser((int) $account->id());
  }

}
