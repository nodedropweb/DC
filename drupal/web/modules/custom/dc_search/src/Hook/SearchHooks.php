<?php

declare(strict_types=1);

namespace Drupal\dc_search\Hook;

use Drupal\comment\CommentInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\search_api\Entity\Index;

/**
 * Hält den Suchindex aktuell, wenn sich Antworten ändern.
 *
 * Die Antworttexte stehen als umgekehrte Referenz im Index der Frage. Search API
 * erkennt eine neue oder geänderte Antwort nicht von selbst, deshalb markieren
 * wir die zugehörige Frage zur Neuindizierung (läuft beim nächsten Cron-Lauf).
 */
final class SearchHooks {

  #[Hook('comment_insert')]
  public function commentInsert(CommentInterface $comment): void {
    $this->markQuestion($comment);
  }

  #[Hook('comment_update')]
  public function commentUpdate(CommentInterface $comment): void {
    $this->markQuestion($comment);
  }

  #[Hook('comment_delete')]
  public function commentDelete(CommentInterface $comment): void {
    $this->markQuestion($comment);
  }

  private function markQuestion(CommentInterface $comment): void {
    $node = $comment->getCommentedEntity();
    $index = Index::load('dc_content');
    if (!$node || $node->getEntityTypeId() !== 'node' || !$index || !$index->status()) {
      return;
    }
    $index->trackItemsUpdated('entity:node', [$node->id() . ':' . $node->language()->getId()]);
  }

}
