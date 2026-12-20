<?php

declare(strict_types=1);

namespace Drupal\dc_bell;

use Drupal\comment\CommentInterface;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Url;
use Drupal\node\NodeInterface;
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

  /** Zwei getrennte Ströme in der Kopfzeile: Abzeichen und alles Übrige (ADR-0074). */
  public const STREAM_AWARDS = 'awards';
  public const STREAM_MESSAGES = 'messages';

  public function __construct(
    private readonly Connection $database,
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly TimeInterface $time,
    private readonly mixed $badges = NULL,
  ) {}

  public static function cacheTag(int $uid): string {
    return 'dc_bell:' . $uid;
  }

  /**
   * Die neuesten Benachrichtigungen, die der Nutzer sehen darf.
   *
   * @return list<array{id:int,seen:bool,kind:string,title:string,text:string,icon:string,created:int,url:string}>
   */
  public function items(AccountInterface $account, int $limit = self::WINDOW, ?string $stream = NULL): array {
    $uid = (int) $account->id();
    if ($uid === 0) {
      return [];
    }
    $query = $this->database->select('danse_notification', 'n');
    $query->innerJoin('danse_event', 'e', 'e.id = n.event');
    $or = $query->orConditionGroup()
      ->condition($query->andConditionGroup()->condition('e.plugin', 'content')->condition('e.reference', 'comment-%', 'LIKE'))
      ->condition($query->andConditionGroup()->condition('e.plugin', 'dc_badge')->condition('e.reference', 'dcbadge-' . $uid . '-%', 'LIKE'))
      ->condition($query->andConditionGroup()->condition('e.plugin', 'dc_note')->condition('e.reference', 'dcnote-' . $uid . '-%', 'LIKE'))
      ->condition($query->andConditionGroup()->condition('e.plugin', 'dc_question')->condition('e.reference', 'dcq-%', 'LIKE'));
    // Je Strom ein eigenes Fenster: Viele Nachrichten verdrängen kein Abzeichen.
    if ($stream !== NULL) {
      $query->condition('e.plugin', 'dc_badge', $stream === self::STREAM_AWARDS ? '=' : '<>');
    }
    $rows = $query->fields('n', ['id', 'seen', 'created'])->fields('e', ['reference', 'plugin', 'label'])
      ->condition('n.uid', $uid)->condition($or)
      ->orderBy('n.id', 'DESC')->range(0, self::WINDOW)->execute()->fetchAll();
    $items = [];
    foreach ($rows as $row) {
      $item = match ($row->plugin) {
        'dc_badge' => $this->badgeItem($row),
        'dc_note' => $this->noteItem($row, $account),
        'dc_question' => $this->questionItem($row, $account),
        default => $this->replyItem($row, $account),
      };
      if ($item !== NULL) {
        $items[] = ['id' => (int) $row->id, 'seen' => (bool) $row->seen, 'created' => (int) $row->created] + $item;
      }
      if (count($items) >= $limit) {
        break;
      }
    }
    return $items;
  }

  /**
   * Glückwunsch zu einem Abzeichen, mit Grund (aus der Beschreibung) und Bild.
   *
   * @return array{kind:string,title:string,text:string,icon:string,url:string}|null
   */
  private function badgeItem(object $row): ?array {
    $parts = explode('-', (string) $row->reference);
    $badge = $parts[2] ?? '';
    $manual = ($parts[3] ?? '') === 'm';
    $def = $this->badges?->definitions()[$badge] ?? NULL;
    $label = trim((string) preg_replace('/[\p{C}\s]+/u', ' ', (string) ($def['label'] ?? $row->label)));
    try {
      $url = Url::fromRoute('dc_community.badge', ['badge' => $badge])->toString();
    }
    catch (\Exception) {
      $url = '/';
    }
    if ($label === '') {
      $text = 'Neues Abzeichen';
    }
    elseif ($manual) {
      $text = 'Das Team hat dir das Abzeichen „' . $label . '“ verliehen.';
    }
    else {
      $reason = self::reason((string) ($def['description'] ?? ''));
      $text = 'Herzlichen Glückwunsch! Du hast das Abzeichen „' . $label . '“ erhalten' . ($reason === '' ? '.' : ', ' . $reason . '.');
    }
    return ['kind' => 'badge', 'title' => $label, 'url' => $url, 'text' => $text, 'icon' => (string) ($def['image'] ?? '')];
  }

  /**
   * Macht aus „Hat die erste Frage gestellt.“ den Grund „weil du die erste Frage gestellt hast“.
   *
   * Nur bei dieser einfachen Form; sonst gibt es keinen Grund (lieber nichts als etwas Schiefes).
   */
  public static function reason(string $description): string {
    $d = trim((string) preg_replace('/\s*\([^)]*\)/u', '', $description));
    $d = rtrim($d, ". \t");
    if (preg_match('/^Hat (.+) (\S+)$/u', $d, $m) && preg_match('/^(?:[a-zäöüß]*ge[a-zäöüß]+(?:t|en)|(?:ver|be|ent|zer)[a-zäöüß]+t|erhalten|bekommen)$/iu', $m[2]) && mb_strlen($d) <= 120) {
      return 'weil du ' . $m[1] . ' ' . $m[2] . ' hast';
    }
    return '';
  }

  /**
   * Neue Frage in einer gefolgten Kategorie: Wer, wo, worum es geht, mit Einladung zu antworten.
   *
   * Der Name steht nur hier auf der Seite (er ist dort ohnehin öffentlich), nie im Matrix-Text.
   *
   * @return array{kind:string,title:string,text:string,icon:string,url:string}|null
   */
  private function questionItem(object $row, AccountInterface $account): ?array {
    $nid = (int) substr((string) $row->reference, strlen('dcq-'));
    $node = $nid > 0 ? $this->entityTypeManager->getStorage('node')->load($nid) : NULL;
    if (!$node instanceof NodeInterface || $node->bundle() !== 'question' || !$node->isPublished() || !$node->access('view', $account)
      || (int) $node->getOwnerId() === (int) $account->id()) {
      return NULL;
    }
    $clean = static fn (string $s): string => trim((string) preg_replace('/[\p{C}\s]+/u', ' ', $s));
    $title = $clean((string) $node->label());
    $short = mb_strlen($title) > 110 ? mb_substr($title, 0, 109) . '…' : $title;
    $who = $clean((string) $node->getOwner()?->getDisplayName());
    $category = '';
    if ($node->hasField('field_category') && !$node->get('field_category')->isEmpty()) {
      $category = $clean((string) $node->get('field_category')->entity?->label());
    }
    $text = 'Neue Frage' . ($who === '' ? '' : ' von ' . $who) . ($category === '' ? '' : ' in ' . $category) . ': „' . $short . '“. Magst du antworten?';
    return ['kind' => 'question', 'title' => $title, 'text' => $text, 'icon' => '', 'url' => $node->toUrl('canonical')->toString()];
  }

  /**
   * Anerkennung: Antwort angenommen oder hilfreich bewertet.
   *
   * @return array{kind:string,title:string,text:string,icon:string,url:string}|null
   */
  private function noteItem(object $row, AccountInterface $account): ?array {
    $parts = explode('-', (string) $row->reference);
    $kind = $parts[2] ?? '';
    $cid = (int) ($parts[3] ?? 0);
    $level = (int) ($parts[4] ?? 0);
    $comment = $cid > 0 ? $this->entityTypeManager->getStorage('comment')->load($cid) : NULL;
    if (!in_array($kind, ['accepted', 'helpful'], TRUE) || !$comment instanceof CommentInterface || !$comment->isPublished() || !$comment->access('view', $account)) {
      return NULL;
    }
    $parent = $comment->getCommentedEntity();
    if ($parent === NULL || !$parent->access('view', $account)) {
      return NULL;
    }
    $title = trim((string) preg_replace('/[\p{C}\s]+/u', ' ', (string) $parent->label()));
    $short = mb_strlen($title) > 90 ? mb_substr($title, 0, 89) . '…' : $title;
    $on = $short === '' ? '' : ' auf „' . $short . '“';
    if ($kind === 'accepted') {
      $text = 'Gute Nachrichten: Deine Antwort' . $on . ' wurde als Lösung angenommen.';
    }
    elseif ($level <= 1) {
      $text = 'Deine Antwort' . $on . ' wurde hilfreich bewertet.';
    }
    else {
      $text = 'Deine Antwort' . $on . ' wurde schon ' . $level . '-mal hilfreich bewertet.';
    }
    return ['kind' => $kind, 'title' => $title, 'text' => $text, 'icon' => '', 'url' => $comment->permalink()->toString()];
  }

  /**
   * @return array{kind:string,title:string,text:string,icon:string,url:string}|null
   */
  private function replyItem(object $row, AccountInterface $account): ?array {
    $cid = (int) substr((string) $row->reference, strlen('comment-'));
    $comment = $cid > 0 ? $this->entityTypeManager->getStorage('comment')->load($cid) : NULL;
    if (!$comment instanceof CommentInterface || !$comment->isPublished() || !$comment->access('view', $account)) {
      return NULL;
    }
    $parent = $comment->getCommentedEntity();
    if ($parent === NULL || !$parent->access('view', $account)) {
      return NULL;
    }
    $uid = (int) $account->id();
    $title = trim((string) preg_replace('/[\p{C}\s]+/u', ' ', (string) $parent->label()));
    $short = mb_strlen($title) > 90 ? mb_substr($title, 0, 89) . '…' : $title;
    $quoted = $short === '' ? '' : ' „' . $short . '“';
    $answeredMine = $comment->hasParentComment() && (int) $comment->getParentComment()?->getOwnerId() === $uid;
    $askedByMe = method_exists($parent, 'getOwnerId') && (int) $parent->getOwnerId() === $uid;
    if ($answeredMine) {
      $text = 'Jemand hat auf deine Antwort geantwortet' . ($quoted === '' ? '' : ' in' . $quoted);
    }
    elseif ($askedByMe) {
      $text = 'Neue Antwort auf deine Frage' . $quoted;
    }
    else {
      $text = 'Neue Antwort auf' . ($quoted === '' ? ' einen Beitrag, dem du folgst' : $quoted);
    }
    return ['kind' => 'reply', 'title' => $title, 'text' => $text, 'icon' => '', 'url' => $comment->permalink()->toString()];
  }

  public function unreadCount(AccountInterface $account, ?string $stream = NULL): int {
    return count(array_filter($this->items($account, self::WINDOW, $stream), static fn (array $i): bool => !$i['seen']));
  }

  /**
   * Markiert eine eigene Benachrichtigung als gelesen und liefert das Ziel (Adresse auf dieser Seite).
   */
  public function open(AccountInterface $account, int $id): ?string {
    foreach (array_merge($this->items($account), $this->items($account, self::WINDOW, self::STREAM_AWARDS)) as $item) {
      if ($item['id'] === $id) {
        $this->markSeen([$id], (int) $account->id());
        return $item['url'];
      }
    }
    return NULL;
  }

  public function markAllSeen(AccountInterface $account): int {
    $all = array_merge($this->items($account), $this->items($account, self::WINDOW, self::STREAM_AWARDS));
    $ids = array_values(array_unique(array_column(array_filter($all, static fn (array $i): bool => !$i['seen']), 'id')));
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
