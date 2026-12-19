<?php

declare(strict_types=1);

namespace Drupal\dc_tenders;

use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\node\NodeInterface;

/**
 * Offene Ausschreibungen für Liste, Seite und Block.
 */
class Tenders {

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly DateFormatterInterface $dateFormatter,
  ) {}

  private function query() {
    return $this->entityTypeManager->getStorage('node')->getQuery()->accessCheck(TRUE)
      ->condition('type', 'tender')
      ->condition('status', 1)
      ->condition('field_tender_state', 'open');
  }

  /**
   * Offene, veröffentlichte Ausschreibungen, neueste zuerst.
   *
   * @return list<array<string,string>>
   *   Zeilen für die Komponente tender-card.
   */
  public function open(int $limit = 20, int $page = 0): array {
    $ids = $this->query()->sort('created', 'DESC')->sort('nid', 'DESC')->range($page * $limit, $limit)->execute();
    $rows = [];
    foreach ($this->entityTypeManager->getStorage('node')->loadMultiple($ids) as $node) {
      $rows[] = $this->row($node);
    }
    return $rows;
  }

  public function count(): int {
    return (int) $this->query()->count()->execute();
  }

  /**
   * @return array<string,string>
   */
  public function row(NodeInterface $node): array {
    $label = function (string $field) use ($node): string {
      $item = $node->hasField($field) ? $node->get($field)->first() : NULL;
      if (!$item || (string) $item->value === '') {
        return '';
      }
      return (string) ($item->getPossibleOptions()[$item->value] ?? '');
    };
    $kind = (string) $node->get('field_tender_kind')->value;
    return [
      'title' => (string) $node->label(),
      'url' => $node->toUrl()->toString(),
      'kind' => $label('field_tender_kind'),
      'from' => $kind === 'migration' ? $label('field_tender_from') : '',
      'budget' => (string) $node->get('field_tender_budget')->value,
      'host' => (string) $node->get('field_tender_host')->value,
      'date' => $this->dateFormatter->format((int) $node->getCreatedTime(), 'custom', 'd.m.Y'),
    ];
  }

}
