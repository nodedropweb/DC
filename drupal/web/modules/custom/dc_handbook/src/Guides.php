<?php

declare(strict_types=1);

namespace Drupal\dc_handbook;

use Drupal\book\BookManagerInterface;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\node\NodeInterface;

/**
 * Handbuch-Beiträge für Liste und Prüfung.
 */
class Guides {

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly DateFormatterInterface $dates,
    private readonly AccountInterface $currentUser,
    private readonly ?BookManagerInterface $books = NULL,
  ) {}

  /**
   * Das Handbuch als Buch: das älteste Buch, dessen Startseite ein Handbuch-Beitrag ist.
   *
   * @return array{bid:int,root:\Drupal\node\NodeInterface,entries:list<array<string,mixed>>,nids:list<int>}|null
   *   NULL, solange es kein Buch gibt.
   */
  public function book(): ?array {
    if (!$this->books) {
      return NULL;
    }
    $storage = $this->entityTypeManager->getStorage('node');
    $bids = array_keys($this->books->getAllBooks());
    sort($bids);
    foreach ($bids as $bid) {
      $root = $storage->load($bid);
      if (!$root instanceof NodeInterface || $root->bundle() !== 'guide' || !$root->access('view')) {
        continue;
      }
      $nids = [(int) $bid];
      $tree = $this->books->bookTreeAllData((int) $bid);
      $top = reset($tree);
      return ['bid' => (int) $bid, 'root' => $root, 'entries' => $this->entries($top['below'] ?? [], $nids), 'nids' => $nids];
    }
    return NULL;
  }

  /**
   * @param array<mixed> $tree
   * @param list<int> $nids
   *
   * @return list<array<string,mixed>>
   */
  private function entries(array $tree, array &$nids): array {
    $entries = [];
    foreach ($tree as $item) {
      $node = $this->entityTypeManager->getStorage('node')->load($item['link']['nid']);
      if (!$node instanceof NodeInterface || !$node->access('view') || !$node->isPublished()) {
        continue;
      }
      $nids[] = (int) $node->id();
      $entries[] = ['node' => $node, 'below' => $this->entries($item['below'] ?? [], $nids)];
    }
    return $entries;
  }

  /**
   * @return array<string,string>
   */
  public function topics(): array {
    $def = $this->entityTypeManager->getStorage('field_storage_config')->load('node.field_guide_topic');
    return $def ? array_map('strval', $def->getSetting('allowed_values')) : [];
  }

  private function query(string $topic = '') {
    $q = $this->entityTypeManager->getStorage('node')->getQuery()->accessCheck(TRUE)->condition('type', 'guide')->condition('status', 1);
    if ($topic !== '' && isset($this->topics()[$topic])) {
      $q->condition('field_guide_topic', $topic);
    }
    return $q;
  }

  public function count(string $topic = '', array $exclude = []): int {
    $query = $this->query($topic);
    if ($exclude) {
      $query->condition('nid', $exclude, 'NOT IN');
    }
    return (int) $query->count()->execute();
  }

  /**
   * @return list<array<string,mixed>>
   */
  public function list(string $topic, int $limit, int $page, array $exclude = []): array {
    $query = $this->query($topic)->sort('changed', 'DESC')->sort('nid', 'DESC')->range($page * $limit, $limit);
    if ($exclude) {
      $query->condition('nid', $exclude, 'NOT IN');
    }
    $ids = $query->execute();
    $rows = [];
    foreach ($this->entityTypeManager->getStorage('node')->loadMultiple($ids) as $node) {
      $rows[] = $this->row($node);
    }
    return $rows;
  }

  /**
   * @return array<string,mixed>
   */
  public function row(NodeInterface $node): array {
    $topics = $this->topics();
    $key = (string) $node->get('field_guide_topic')->value;
    $versions = [];
    foreach ($node->get('field_guide_version') as $item) {
      $versions[] = 'Drupal ' . $item->value;
    }
    $media = 0;
    foreach ($node->get('field_guide_media') as $item) {
      $media += GuideMedia::parse((string) $item->uri) ? 1 : 0;
    }
    return [
      'title' => (string) $node->label(), 'url' => $node->toUrl()->toString(), 'summary' => (string) $node->get('field_guide_summary')->value,
      'topic' => $topics[$key] ?? '', 'versions' => implode(', ', $versions),
      'author' => $node->getOwner() ? $node->getOwner()->getDisplayName() : '',
      'date' => $this->dates->format((int) $node->getChangedTime(), 'custom', 'd.m.Y'), 'media' => $media,
    ];
  }

  /**
   * Unveröffentlichte Beiträge, älteste zuerst.
   *
   * @return list<\Drupal\node\NodeInterface>
   */
  public function pending(): array {
    $ids = $this->entityTypeManager->getStorage('node')->getQuery()->accessCheck(FALSE)->condition('type', 'guide')->condition('status', 0)->sort('changed', 'ASC')->execute();
    return array_values($this->entityTypeManager->getStorage('node')->loadMultiple($ids));
  }

  public function publish(int $nid): bool {
    $node = $this->entityTypeManager->getStorage('node')->load($nid);
    if (!$node instanceof NodeInterface || $node->bundle() !== 'guide' || $node->isPublished()) {
      return FALSE;
    }
    $node->setNewRevision(TRUE);
    $node->setRevisionLogMessage('Von der Moderation veröffentlicht.');
    $node->setRevisionUserId((int) $this->currentUser->id());
    $node->setPublished()->save();
    return TRUE;
  }

  public function reject(int $nid): bool {
    $node = $this->entityTypeManager->getStorage('node')->load($nid);
    if (!$node instanceof NodeInterface || $node->bundle() !== 'guide' || $node->isPublished()) {
      return FALSE;
    }
    $node->delete();
    return TRUE;
  }

}
