<?php

declare(strict_types=1);

namespace Drupal\dc_forum;

use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * Kategorien als Baum mit Farbindex (1–6, stabil aus der Term-ID) und Fragenanzahl.
 *
 * Die Anzahl einer übergeordneten Kategorie enthält die Fragen ihrer
 * Unterkategorien.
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
   * Kategorien in Baumreihenfolge (Gewicht, Name), veröffentlichte zuerst nach Tiefe.
   *
   * @return list<array{tid:int,label:string,color:int,count:int,depth:int,parent:int}>
   */
  public function all(): array {
    $rows = $this->entityTypeManager->getStorage('taxonomy_term')->loadTree('categories', 0, NULL, FALSE);
    $rows = array_values(array_filter($rows, static fn ($r) => (int) ($r->status ?? 1) === 1));

    $query = $this->database->select('node__field_category', 'c');
    $query->innerJoin('node_field_data', 'n', 'n.nid = c.entity_id AND n.default_langcode = 1');
    $query->condition('n.status', 1)->condition('n.type', 'question');
    $query->addField('c', 'field_category_target_id', 'tid');
    $query->addExpression('COUNT(n.nid)', 'cnt');
    $query->groupBy('c.field_category_target_id');
    $own = array_map('intval', $query->execute()->fetchAllKeyed());

    $parent = [];
    foreach ($rows as $r) {
      $parent[(int) $r->tid] = (int) ($r->parents[0] ?? 0);
    }
    $total = [];
    foreach ($parent as $tid => $_) {
      $total[$tid] = ($total[$tid] ?? 0) + ($own[$tid] ?? 0);
      // Anzahl in alle Vorfahren übernehmen (Schutz gegen Zyklen durch Schrittgrenze).
      $up = $parent[$tid];
      for ($i = 0; $up > 0 && isset($parent[$up]) && $i < 10; $i++) {
        $total[$up] = ($total[$up] ?? 0) + ($own[$tid] ?? 0);
        $up = $parent[$up];
      }
    }
    $items = [];
    foreach ($rows as $r) {
      $tid = (int) $r->tid;
      $items[] = [
        'tid' => $tid,
        'label' => (string) $r->name,
        'color' => self::colorFor($tid),
        'count' => (int) ($total[$tid] ?? 0),
        'depth' => (int) $r->depth,
        'parent' => $parent[$tid],
      ];
    }
    return $items;
  }

  /**
   * Die Kategorie und alle Unterkategorien (Term-IDs).
   *
   * @return list<int>
   */
  public function withDescendants(int $tid): array {
    $rows = $this->entityTypeManager->getStorage('taxonomy_term')->loadTree('categories', $tid, NULL, FALSE);
    return array_values(array_unique(array_merge([$tid], array_map(static fn ($r) => (int) $r->tid, $rows))));
  }

}
