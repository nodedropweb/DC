<?php

declare(strict_types=1);

namespace Drupal\dc_pages;

use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * Links für die Fußzeile: veröffentlichte feste Seiten nach Reihenfolge und Titel.
 */
class PageLinks {

  public function __construct(private readonly EntityTypeManagerInterface $entityTypeManager) {}

  /**
   * @return list<array{label:string,url:string}>
   */
  public function footer(): array {
    $storage = $this->entityTypeManager->getStorage('node');
    $ids = $storage->getQuery()->accessCheck(TRUE)
      ->condition('type', 'static_page')->condition('status', 1)->execute();
    $items = [];
    foreach ($storage->loadMultiple($ids) as $node) {
      $items[] = [
        'weight' => (int) ($node->get('field_page_weight')->value ?? 0),
        'label' => (string) $node->label(),
        'url' => $node->toUrl()->toString(),
      ];
    }
    usort($items, static fn (array $a, array $b) => [$a['weight'], $a['label']] <=> [$b['weight'], $b['label']]);
    return array_map(static fn (array $i) => ['label' => $i['label'], 'url' => $i['url']], $items);
  }

}
