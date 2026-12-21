<?php

declare(strict_types=1);

namespace Drupal\dc_admin\Access;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Menu\MenuLinkTreeInterface;
use Drupal\Core\Menu\MenuTreeParameters;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Session\AccountInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Ein Bereich der Verwaltungsübersicht ist nur da, wenn mindestens eine seiner Seiten für das Konto erreichbar ist (ADR-0084).
 *
 * Sonst bekäme jemand mit wenigen Rechten leere Bereiche mit „Zugriff verweigert“ zu sehen.
 */
final class SectionAccess implements ContainerInjectionInterface {

  public function __construct(private readonly MenuLinkTreeInterface $tree) {}

  public static function create(ContainerInterface $container): static {
    return new static($container->get('menu.link_tree'));
  }

  public function check(RouteMatchInterface $route_match, AccountInterface $account): AccessResultInterface {
    $plugin_id = (string) $route_match->getRouteObject()?->getDefault('_dc_section');
    $permission = AccessResult::allowedIfHasPermission($account, 'access dc admin');
    if ($plugin_id === '' || !$permission->isAllowed()) {
      return $permission;
    }
    $parameters = (new MenuTreeParameters())->setRoot($plugin_id)->excludeRoot()->setMaxDepth(1)->onlyEnabledLinks();
    $tree = $this->tree->load('admin', $parameters);
    $tree = $this->tree->transform($tree, [['callable' => 'menu.default_tree_manipulators:checkAccess']]);
    return $permission->andIf(AccessResult::allowedIf($tree !== []))->addCacheContexts(['user.permissions'])->addCacheTags(['config:system.menu.admin']);
  }

}
