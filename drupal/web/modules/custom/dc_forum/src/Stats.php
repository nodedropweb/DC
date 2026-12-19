<?php

declare(strict_types=1);

namespace Drupal\dc_forum;

use Drupal\Core\Database\Connection;
use Drupal\dc_community\AcceptedAnswer;

/**
 * Öffentliche Gesamtzahlen für den Kopfbereich: Fragen, Antworten, gelöste Fragen.
 *
 * Gezählt wird nur Veröffentlichtes; es werden keine personenbezogenen Daten
 * gelesen. Der Aufrufer hängt die Cache-Tags node_list:question und comment_list an.
 */
class Stats {

  public function __construct(private readonly Connection $database) {}

  /**
   * @return array{questions:int,answers:int,solved:int}
   */
  public function summary(): array {
    $questions = $this->database->select('node_field_data', 'n')
      ->condition('n.type', 'question')->condition('n.status', 1)->condition('n.default_langcode', 1);
    $solved = clone $questions;
    $solved->condition($solved->orConditionGroup()
      ->isNotNull('n.' . AcceptedAnswer::FIELD)
      ->condition('n.' . AcceptedAnswer::SOLVED_FIELD, 1));

    $answers = $this->database->select('comment_field_data', 'c');
    $answers->innerJoin('node_field_data', 'n', "n.nid = c.entity_id AND c.entity_type = 'node'");
    $answers->condition('c.comment_type', 'answer')->condition('c.status', 1)->condition('c.default_langcode', 1)
      ->condition('n.type', 'question')->condition('n.status', 1)->condition('n.default_langcode', 1);

    return [
      'questions' => (int) $questions->countQuery()->execute()->fetchField(),
      'answers' => (int) $answers->countQuery()->execute()->fetchField(),
      'solved' => (int) $solved->countQuery()->execute()->fetchField(),
    ];
  }

}
