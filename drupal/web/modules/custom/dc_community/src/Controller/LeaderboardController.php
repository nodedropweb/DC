<?php

declare(strict_types=1);

namespace Drupal\dc_community\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\dc_community\Leaderboard;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Bestenliste (ADR-0057): öffentlich, ohne Zusatzdaten, mit Zeitraum als Reiter.
 */
final class LeaderboardController extends ControllerBase {

  public function __construct(private readonly Leaderboard $leaderboard) {}

  public static function create(ContainerInterface $container): self {
    return new self($container->get('dc_community.leaderboard'));
  }

  public function page(Request $request): array {
    $period = (string) $request->query->get('zeitraum', 'gesamt');
    if (!isset(Leaderboard::PERIODS[$period])) {
      $period = 'gesamt';
    }
    $link_names = $this->currentUser()->hasPermission('access user profiles');
    $rows = [];
    foreach ($this->leaderboard->top($period, $request->server->getInt('REQUEST_TIME', time())) as $row) {
      $rows[] = $row + [
        'url' => $link_names ? Url::fromRoute('entity.user.canonical', ['user' => $row['uid']])->toString() : '',
        'hue' => $row['uid'] % 12,
      ];
    }
    $tabs = [];
    foreach (Leaderboard::PERIODS as $key => [$label]) {
      $tabs[] = ['key' => $key, 'label' => $this->t($label), 'active' => $key === $period,
        'url' => Url::fromRoute('dc_community.leaderboard', [], ['query' => $key === 'gesamt' ? [] : ['zeitraum' => $key]])->toString()];
    }
    return [
      '#type' => 'component',
      '#component' => 'dc_theme:leaderboard',
      '#props' => ['tabs' => $tabs, 'rows' => $rows, 'period' => $period],
      // Kurz zwischenspeichern: die Liste ist für alle gleich, Stimmen ändern sich laufend.
      '#cache' => ['max-age' => 300, 'contexts' => ['url.query_args:zeitraum', 'user.permissions']],
    ];
  }

}
