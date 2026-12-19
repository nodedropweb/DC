<?php

declare(strict_types=1);

namespace Drupal\dc_community\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Url;
use Drupal\dc_community\Badge\BadgeCatalog;
use Drupal\dc_community\Badge\BadgeEngine;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Übersicht aller Abzeichen und Einzelseite je Abzeichen (ADR-0051).
 */
final class BadgesController extends ControllerBase {

  public function __construct(
    private readonly BadgeEngine $engine,
    private readonly AccountProxyInterface $account,
    private readonly DateFormatterInterface $dates,
  ) {}

  public static function create(ContainerInterface $container): self {
    return new self($container->get('dc_community.badges'), $container->get('current_user'), $container->get('date.formatter'));
  }

  private function cacheMeta(array $extra = []): array {
    return ['contexts' => ['user'], 'tags' => [BadgeEngine::TAG_ALL, 'config:dc_community.badges']] + $extra;
  }

  public function overview(): array {
    $mine = $this->account->isAuthenticated() ? $this->engine->awardedMap((int) $this->account->id()) : [];
    $counts = $this->engine->counts();
    $groups = [];
    foreach (BadgeCatalog::GROUPS as $key => $label) {
      $groups[$key] = ['label' => $label, 'items' => []];
    }
    foreach ($this->engine->definitions() as $id => $def) {
      if (!$def['enabled']) {
        continue;
      }
      $groups[$def['group']]['items'][] = [
        'id' => $id, 'label' => $def['label'], 'description' => $def['description'], 'type' => $def['type'], 'type_name' => $def['type_name'],
        'image' => $def['image'], 'url' => $def['url'], 'count' => $counts[$id] ?? 0,
        'earned' => isset($mine[$id]) ? $this->dates->format($mine[$id], 'custom', 'd.m.Y') : '',
      ];
    }
    return [
      '#type' => 'component',
      '#component' => 'dc_theme:badges',
      '#props' => ['groups' => array_values(array_filter($groups, static fn (array $g): bool => !empty($g['items']))), 'signed_in' => $this->account->isAuthenticated()],
      '#cache' => $this->cacheMeta(),
    ];
  }

  private function definition(string $badge): array {
    $def = $this->engine->definitions()[$badge] ?? NULL;
    if (!$def || !$def['enabled']) {
      throw new NotFoundHttpException();
    }
    return $def;
  }

  public function title(string $badge): string {
    return $this->definition($badge)['label'];
  }

  public function detail(string $badge): array {
    $def = $this->definition($badge);
    $mine = $this->account->isAuthenticated() ? ($this->engine->awardedMap((int) $this->account->id())[$badge] ?? NULL) : NULL;
    $item = [
      'id' => $badge, 'label' => $def['label'], 'description' => $def['description'], 'type' => $def['type'], 'type_name' => $def['type_name'],
      'image' => $def['image'], 'group' => $def['group_label'], 'manual' => $def['kind'] === 'manual',
    ];
    return [
      '#type' => 'component',
      '#component' => 'dc_theme:badge-detail',
      '#props' => [
        'item' => $item,
        'count' => $this->engine->counts()[$badge] ?? 0,
        'earned' => $mine ? $this->dates->format($mine, 'custom', 'd.m.Y') : '',
        'signed_in' => $this->account->isAuthenticated(),
        'overview_url' => Url::fromRoute('dc_community.badges')->toString(),
      ],
      '#cache' => $this->cacheMeta(),
    ];
  }

}
