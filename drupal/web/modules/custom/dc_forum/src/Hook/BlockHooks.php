<?php

declare(strict_types=1);

namespace Drupal\dc_forum\Hook;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\block\BlockInterface;

/**
 * Auf Fragen- und Artikelseiten steht der Titel als H1 im Beitrag selbst (mit Angaben davor),
 * auf der Fragenliste im Kopfbereich (Komponente hero).
 *
 * Der Seitentitel-Block würde ihn doppeln. Überall sonst bleibt er sichtbar,
 * damit jede Seite genau eine H1 hat (Barrierefreiheit, WCAG 2.4.6).
 */
final class BlockHooks {

  public function __construct(private readonly RouteMatchInterface $routeMatch) {}

  #[Hook('block_access')]
  public function blockAccess(BlockInterface $block, string $operation, AccountInterface $account): AccessResultInterface {
    if ($operation !== 'view' || $block->getPluginId() !== 'page_title_block') {
      return AccessResult::neutral();
    }
    if ($this->routeMatch->getRouteName() === 'dc_forum.list') {
      return AccessResult::forbidden()->addCacheContexts(['route']);
    }
    $node = $this->routeMatch->getRouteName() === 'entity.node.canonical' ? $this->routeMatch->getParameter('node') : NULL;
    $hide = is_object($node) && method_exists($node, 'bundle') && in_array($node->bundle(), ['question', 'news'], TRUE);
    return AccessResult::forbiddenIf($hide)->addCacheContexts(['route'])->addCacheTags($hide ? ['node:' . $node->id()] : []);
  }

}
