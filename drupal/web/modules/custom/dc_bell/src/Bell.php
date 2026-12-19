<?php

declare(strict_types=1);

namespace Drupal\dc_bell;

use Drupal\comment\CommentInterface;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Component\Datetime\TimeInterface;

/**
 * Glocke: ungelesene Danse-Benachrichtigungen eines Mitglieds auf der Seite selbst (ADR-0058).
 *
 * Es entsteht kein eigener Datenbestand. Gelesen wird, was Danse schon für den Nutzer
 * angelegt hat (neue Antworten auf gefolgte Fragen); „gelesen“ ist das vorhandene Feld `seen`.
 * Angezeigt wird nur, was der Nutzer ohnehin sehen darf: Fragetitel und Link, kein Antworttext.
 */
class Bell {

  /** So viele der neuesten Benachrichtigungen werden betrachtet. */
  public const WINDOW = 50;

  public function __construct(
    private readonly Connection $database,
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly TimeInterface $time,
  ) {}

  public static function cacheTag(int $uid): string {
    return 'dc_bell:' . $uid;
  }

  /**
   * Die neuesten Benachrichtigungen zu Antworten, die der Nutzer sehen darf.
   *
   * @return list<array{id:int,seen:bool,title:string,text:string,created:int,comment:int}>
   */
  public function items(AccountInterface $account, int $limit = self::WINDOW): array {
    $uid = (int) $account->id();
    if ($uid === 0) {
      return [];
    }
    $query = $this->database->select('danse_notification', 'n');
    $query->innerJoin('danse_event', 'e', 'e.id = n.event');
    $rows = $query->fields('n', ['id', 'seen', 'created'])->fields('e', ['reference'])
      ->condition('n.uid', $uid)->condition('e.plugin', 'content')->condition('e.reference', 'comment-%', 'LIKE')
      ->orderBy('n.id', 'DESC')->range(0, self::WINDOW)->execute()->fetchAll();
    $comments = $this->entityTypeManager->getStorage('comment');
    $items = [];
    foreach ($rows as $row) {
      $cid = (int) substr((string) $row->reference, strlen('comment-'));
      $comment = $cid > 0 ? $comments->load($cid) : NULL;
      if (!$comment instanceof CommentInterface || !$comment->isPublished() || !$comment->access('view', $account)) {
        continue;
      }
      $parent = $comment->getCommentedEntity();
      if ($parent === NULL || !$parent->access('view', $account)) {
        continue;
      }
      $title = trim((string) preg_replace('/[\p{C}\s]+/u', ' ', (string) $parent->label()));
      $items[] = [
        'id' => (int) $row->id, 'seen' => (bool) $row->seen, 'title' => $title, 'comment' => $cid,
        'text' => $title === '' ? 'Neue Antwort' : 'Neue Antwort auf „' . (mb_strlen($title) > 90 ? mb_substr($title, 0, 89) . '…' : $title) . '“',
        'created' => (int) $row->created,
      ];
      if (count($items) >= $limit) {
        break;
      }
    }
    return $items;
  }

  public function unreadCount(AccountInterface $account): int {
    return count(array_filter($this->items($account), static fn (array $i): bool => !$i['seen']));
  }

  /**
   * Markiert eine eigene Benachrichtigung als gelesen und liefert die zugehörige Antwort-ID.
   */
  public function open(AccountInterface $account, int $id): ?int {
    foreach ($this->items($account) as $item) {
      if ($item['id'] === $id) {
        $this->markSeen([$id], (int) $account->id());
        return $item['comment'];
      }
    }
    return NULL;
  }

  public function markAllSeen(AccountInterface $account): int {
    $ids = array_column(array_filter($this->items($account), static fn (array $i): bool => !$i['seen']), 'id');
    $this->markSeen($ids, (int) $account->id());
    return count($ids);
  }

  /**
   * @param int[] $ids
   */
  private function markSeen(array $ids, int $uid): void {
    if ($ids) {
      $this->database->update('danse_notification')->fields(['seen' => 1, 'changed' => $this->time->getRequestTime()])
        ->condition('id', $ids, 'IN')->condition('uid', $uid)->execute();
      $this->entityTypeManager->getStorage('danse_notification')->resetCache($ids);
    }
    Cache::invalidateTags([self::cacheTag($uid)]);
  }

}
