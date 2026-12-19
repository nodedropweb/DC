<?php

declare(strict_types=1);

namespace Drupal\dc_community;

use Drupal\Core\Database\Connection;

/**
 * Reputation eines Nutzers aus erhaltenen Votes und akzeptierten Antworten.
 *
 * Wird bei Bedarf berechnet, nicht gespeichert: Es entsteht kein zusätzlicher
 * Datenbestand, und beim Löschen von Votes/Antworten stimmt der Wert sofort.
 * Votes auf eigene Beiträge und Selbst-Akzeptierung zählen nie.
 */
class Reputation {

  public function __construct(
    private readonly Connection $database,
    private readonly ReputationCalculator $calculator,
  ) {}

  public function forUser(int $uid): int {
    return $this->score($this->stats($uid));
  }

  /**
   * Punkte aus bereits berechneten Kennzahlen.
   *
   * @param array{up:int,down:int,accepted:int} $stats
   */
  public function score(array $stats): int {
    return $this->calculator->score($stats['up'], $stats['down'], $stats['accepted']);
  }

  /**
   * Kennzahlen eines Nutzers (Grundlage für Reputation und Badges).
   *
   * @return array{up:int,down:int,accepted:int,answers:int,questions:int,days:int}
   */
  public function stats(int $uid): array {
    $votes = $this->database->select('votingapi_vote', 'v');
    $votes->innerJoin('comment_field_data', 'c', 'c.cid = v.entity_id AND c.default_langcode = 1');
    $votes->condition('v.type', VoteManager::VOTE_TYPE)
      ->condition('v.entity_type', 'comment')
      ->condition('c.uid', $uid)
      ->condition('v.user_id', $uid, '<>');
    $votes->addExpression('SUM(CASE WHEN v.value > 0 THEN 1 ELSE 0 END)', 'up');
    $votes->addExpression('SUM(CASE WHEN v.value < 0 THEN 1 ELSE 0 END)', 'down');
    $row = $votes->execute()->fetchAssoc();

    $accepted = $this->database->select('node_field_data', 'n');
    $accepted->innerJoin('comment_field_data', 'c', 'c.cid = n.' . AcceptedAnswer::FIELD . ' AND c.default_langcode = 1');
    $accepted->condition('c.uid', $uid)->condition('n.uid', $uid, '<>')
      ->condition('n.default_langcode', 1);

    $answers = $this->database->select('comment_field_data', 'c')
      ->condition('c.uid', $uid)->condition('c.status', 1)
      ->condition('c.default_langcode', 1)->condition('c.entity_type', 'node');

    $questions = $this->database->select('node_field_data', 'q')
      ->condition('q.uid', $uid)->condition('q.type', 'question')
      ->condition('q.status', 1)->condition('q.default_langcode', 1);
    $created = (int) $this->database->select('users_field_data', 'u')
      ->fields('u', ['created'])->condition('u.uid', $uid)->condition('u.default_langcode', 1)
      ->execute()->fetchField();

    return [
      'questions' => (int) $questions->countQuery()->execute()->fetchField(),
      'days' => $created > 0 ? max(0, intdiv(\Drupal::time()->getRequestTime() - $created, 86400)) : 0,
      'up' => (int) ($row['up'] ?? 0),
      'down' => (int) ($row['down'] ?? 0),
      'accepted' => (int) $accepted->countQuery()->execute()->fetchField(),
      'answers' => (int) $answers->countQuery()->execute()->fetchField(),
    ];
  }

}
