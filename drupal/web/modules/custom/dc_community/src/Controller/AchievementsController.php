<?php

declare(strict_types=1);

namespace Drupal\dc_community\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\dc_community\BadgeCalculator;
use Drupal\dc_community\Hook\CommunityHooks;
use Drupal\dc_community\Reputation;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Übersicht aller Erfolge, bei Anmeldung mit dem eigenen Stand.
 */
final class AchievementsController extends ControllerBase {

  public function __construct(
    private readonly BadgeCalculator $badges,
    private readonly Reputation $reputation,
    private readonly AccountProxyInterface $account,
  ) {}

  public static function create(ContainerInterface $container): self {
    return new self(
      $container->get('dc_community.badges'),
      $container->get('dc_community.reputation'),
      $container->get('current_user'),
    );
  }

  public function page(): array {
    $signedIn = $this->account->isAuthenticated();
    $stats = $signedIn ? $this->reputation->stats((int) $this->account->id()) : [];
    $score = $signedIn ? $this->reputation->forUser((int) $this->account->id()) : 0;
    return [
      '#type' => 'component',
      '#component' => 'dc_theme:achievements',
      '#props' => [
        'signed_in' => $signedIn,
        'reputation' => $score,
        'items' => $this->badges->progress($stats, $score),
      ],
      '#cache' => [
        'contexts' => ['user'],
        'tags' => [CommunityHooks::ALL_VOTES_TAG, 'comment_list', 'node_list'],
        'max-age' => 3600,
      ],
    ];
  }

}
