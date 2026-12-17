<?php

declare(strict_types=1);

namespace Drupal\dc_forum;

use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * Kategorien mit Farbindex (1–6, stabil aus der Term-ID) und Fragenanzahl.
 */
class Categories {

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly Connection $database,
  ) {}

  public static function colorFor(int $tid): int {
    return (($tid - 1) % 6) + 1;
  }

  /**
   * @return list<array{tid:int,label:string,color:int,count:int}>
   */
  public function all(): array {
    $terms = $this->entityTypeManager->getStorage('taxonomy_term')->loadByProperties(['vid' => 'categories', 'status' => 1]);
    uasort($terms, static fn ($a, $b) => [$a->getWeight(), $a->label()] <=> [$b->getWeight(), $b->label()]);
    $query = $this->database->select('node__field_category', 'c');
    $query->innerJoin('node_field_data', 'n', 'n.nid = c.entity_id AND n.default_langcode = 1');
    $query->condition('n.status', 1)->condition('n.type', 'question');
    $query->addField('c', 'field_category_target_id', 'tid');
    $query->addExpression('COUNT(n.nid)', 'cnt');
    $query->groupBy('c.field_category_target_id');
    $counts = $query->execute()->fetchAllKeyed();
    $items = [];
    foreach ($terms as $term) {
      $items[] = [
        'tid' => (int) $term->id(),
        'label' => (string) $term->label(),
        'color' => self::colorFor((int) $term->id()),
        'count' => (int) ($counts[$term->id()] ?? 0),
      ];
    }
    return $items;
  }

}
