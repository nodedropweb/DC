<?php

declare(strict_types=1);

namespace Drupal\dc_forum;

use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\dc_community\AcceptedAnswer;

/**
 * Themenliste: Filter Neu, Unbeantwortet, Gelöst, Top.
 */
class Topics {

  public const FILTERS = ['neu', 'unbeantwortet', 'geloest', 'top'];

  public function __construct(
    private readonly Connection $database,
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly Categories $categories,
  ) {}

  /**
   * @return array{rows: list<array<string,mixed>>, has_more: bool}
   */
  public function list(string $filter, ?int $tid, int $page, int $perPage = 20, ?string $version = NULL): array {
    $query = $this->database->select('node_field_data', 'n');
    $query->addTag('node_access');
    $query->innerJoin('node__field_category', 'c', 'c.entity_id = n.nid AND c.deleted = 0');
    $query->leftJoin('comment_entity_statistics', 's', "s.entity_id = n.nid AND s.entity_type = 'node' AND s.field_name = 'comments'");
    $query->innerJoin('users_field_data', 'u', 'u.uid = n.uid AND u.default_langcode = 1');
    $query->leftJoin('node__field_drupal_version', 'v', 'v.entity_id = n.nid AND v.deleted = 0 AND v.delta = 0');
    $query->condition('n.type', 'question')->condition('n.status', 1)->condition('n.default_langcode', 1);
    $query->fields('n', ['nid', 'title', 'uid', AcceptedAnswer::FIELD, AcceptedAnswer::SOLVED_FIELD]);
    $query->addField('n', 'created', 'created');
    $query->addField('c', 'field_category_target_id', 'tid');
    $query->addField('u', 'name', 'author');
    $query->addField('v', 'field_drupal_version_value', 'version');
    $query->addExpression('COALESCE(s.comment_count, 0)', 'replies');
    $query->addExpression('COALESCE(s.last_comment_timestamp, n.created)', 'activity');
    if ($tid !== NULL) {
      // Eine übergeordnete Kategorie zeigt auch die Fragen ihrer Unterkategorien.
      $query->condition('c.field_category_target_id', $this->categories->withDescendants($tid), 'IN');
    }
    if ($version !== NULL && $version !== '') {
      $query->condition('v.field_drupal_version_value', $version);
    }
    switch ($filter) {
      case 'unbeantwortet':
        $query->where('COALESCE(s.comment_count, 0) = 0');
        break;

      case 'geloest':
        $query->condition($query->orConditionGroup()
          ->isNotNull('n.' . AcceptedAnswer::FIELD)
          ->condition('n.' . AcceptedAnswer::SOLVED_FIELD, 1));
        break;
    }
    if ($filter === 'top') {
      $query->orderBy('replies', 'DESC');
    }
    $query->orderBy('activity', 'DESC')->orderBy('n.nid', 'DESC');
    $query->range($page * $perPage, $perPage + 1);
    $found = $query->execute()->fetchAll(\Drupal\Core\Database\Statement\FetchAs::Associative);
    $hasMore = count($found) > $perPage;
    $found = array_slice($found, 0, $perPage);

    $terms = $this->entityTypeManager->getStorage('taxonomy_term')->loadMultiple(array_unique(array_column($found, 'tid')));
    $rows = [];
    foreach ($found as $r) {
      $term = $terms[$r['tid']] ?? NULL;
      $rows[] = [
        'nid' => (int) $r['nid'],
        'title' => (string) $r['title'],
        'uid' => (int) $r['uid'],
        'author' => (string) $r['author'],
        'tid' => (int) $r['tid'],
        'category' => $term ? (string) $term->label() : '',
        'solved' => $r[AcceptedAnswer::FIELD] !== NULL || (int) ($r[AcceptedAnswer::SOLVED_FIELD] ?? 0) === 1,
        'replies' => (int) $r['replies'],
        'activity' => (int) $r['activity'],
        'version' => (string) ($r['version'] ?? ''),
      ];
    }
    return ['rows' => $rows, 'has_more' => $hasMore];
  }

}
