<?php

declare(strict_types=1);

namespace Drupal\dc_events;

use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\node\NodeInterface;

/**
 * Kommende und vergangene Veranstaltungen für Liste, Seite und Block.
 */
class Events {

  public const STORAGE_FORMAT = 'Y-m-d\TH:i:s';

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly DateFormatterInterface $dateFormatter,
  ) {}

  private function query(bool $upcoming, ?int $now = NULL) {
    $limit = gmdate(self::STORAGE_FORMAT, $now ?? time());
    // Eine Veranstaltung gilt bis zu ihrem Ende als kommend (auch wenn sie läuft).
    return $this->entityTypeManager->getStorage('node')->getQuery()->accessCheck(TRUE)
      ->condition('type', 'event')
      ->condition('status', 1)
      ->condition('field_event_when.end_value', $limit, $upcoming ? '>=' : '<');
  }

  /**
   * @return list<array<string,mixed>>
   *   Zeilen für die Komponente event-card.
   */
  public function list(bool $upcoming, int $limit = 20, int $page = 0, ?int $now = NULL): array {
    $ids = $this->query($upcoming, $now)
      ->sort('field_event_when.value', $upcoming ? 'ASC' : 'DESC')
      ->sort('nid', 'ASC')
      ->range($page * $limit, $limit)->execute();
    $rows = [];
    foreach ($this->entityTypeManager->getStorage('node')->loadMultiple($ids) as $node) {
      $rows[] = $this->row($node, !$upcoming);
    }
    return $rows;
  }

  public function count(bool $upcoming, ?int $now = NULL): int {
    return (int) $this->query($upcoming, $now)->count()->execute();
  }

  /**
   * @return array<string,mixed>
   */
  public function row(NodeInterface $node, bool $past = FALSE): array {
    $label = function (string $field) use ($node): string {
      $item = $node->get($field)->first();
      if (!$item || (string) $item->value === '') {
        return '';
      }
      return (string) ($item->getPossibleOptions()[$item->value] ?? '');
    };
    $when = $node->get('field_event_when')->first();
    $start = $when?->start_date;
    $end = $when?->end_date;
    $group = $node->get('field_event_group')->entity;
    $row = [
      'title' => (string) $node->label(),
      'url' => $node->toUrl()->toString(),
      'day' => '',
      'month' => '',
      'when' => '',
      'kind' => $label('field_event_kind'),
      'format' => $label('field_event_format'),
      'place' => (string) $node->get('field_event_place')->value,
      'group' => $group ? (string) $group->label() : '',
      'past' => $past,
    ];
    if ($start) {
      $s = $start->getTimestamp();
      $e = $end ? $end->getTimestamp() : $s;
      $fmt = fn (int $t, string $f): string => $this->dateFormatter->format($t, 'custom', $f);
      $row['day'] = $fmt($s, 'j');
      $row['month'] = $fmt($s, 'M');
      $row['when'] = $fmt($s, 'd.m.Y') === $fmt($e, 'd.m.Y')
        ? $fmt($s, 'd.m.Y, H:i') . '–' . $fmt($e, 'H:i') . ' Uhr'
        : $fmt($s, 'd.m.Y, H:i') . ' – ' . $fmt($e, 'd.m.Y, H:i') . ' Uhr';
    }
    return $row;
  }

}
