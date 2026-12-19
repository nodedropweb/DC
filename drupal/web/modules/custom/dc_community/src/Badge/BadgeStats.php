<?php

declare(strict_types=1);

namespace Drupal\dc_community\Badge;

use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\dc_community\Reputation;
use Drupal\dc_community\VoteManager;

/**
 * Kennzahlen eines Nutzers für die Regeln der Abzeichen.
 *
 * Alles wird bei Bedarf berechnet; es gibt keine zusätzliche Kennzahlen-Tabelle.
 */
class BadgeStats {

  public function __construct(
    private readonly Connection $database,
    private readonly Reputation $reputation,
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * @return array<string,int>
   *   Schlüssel siehe BadgeCatalog::METRICS.
   */
  public function forUser(int $uid): array {
    $m = array_fill_keys(BadgeCatalog::METRICS, 0);
    $base = $this->reputation->stats($uid);
    $m['answers'] = $base['answers'];
    $m['questions'] = $base['questions'];
    $m['accepted'] = $base['accepted'];
    $m['up_received'] = $base['up'];
    $m['days'] = $base['days'];
    $m['posts'] = $base['answers'] + $base['questions'];
    $m['reputation'] = $this->reputation->score($base);

    // Antworten mit Codebeispiel oder Link.
    $comments = $this->database->select('comment_field_data', 'c')->fields('c', ['cid'])
      ->condition('c.uid', $uid)->condition('c.status', 1)->condition('c.default_langcode', 1)->condition('c.entity_type', 'node');
    if ($this->database->schema()->tableExists('comment__comment_body')) {
      $comments->leftJoin('comment__comment_body', 'b', 'b.entity_id = c.cid AND b.deleted = 0');
      $comments->addField('b', 'comment_body_value', 'body');
      foreach ($comments->execute() as $row) {
        $body = (string) ($row->body ?? '');
        $m['answers_with_code'] += stripos($body, '<pre') !== FALSE ? 1 : 0;
        $m['posts_with_link'] += stripos($body, 'href=') !== FALSE ? 1 : 0;
      }
    }

    // Positive Bewertungen je eigener Antwort (ohne Selbstbewertung).
    $votes = $this->database->select('votingapi_vote', 'v');
    $votes->innerJoin('comment_field_data', 'c', 'c.cid = v.entity_id AND c.default_langcode = 1');
    $votes->condition('v.type', VoteManager::VOTE_TYPE)->condition('v.entity_type', 'comment')
      ->condition('c.uid', $uid)->condition('v.user_id', $uid, '<>')->condition('v.value', 0, '>');
    $votes->addField('v', 'entity_id', 'cid');
    $votes->addExpression('COUNT(*)', 'n');
    $votes->groupBy('v.entity_id');
    foreach ($votes->execute() as $row) {
      $n = (int) $row->n;
      $m['best_answer_up'] = max($m['best_answer_up'], $n);
      $m['posts_liked'] += $n >= 1 ? 1 : 0;
      $m['posts_liked2'] += $n >= 2 ? 1 : 0;
      $m['posts_liked5'] += $n >= 5 ? 1 : 0;
    }

    // Vergebene positive Bewertungen.
    $given = $this->database->select('votingapi_vote', 'g')
      ->condition('g.type', VoteManager::VOTE_TYPE)->condition('g.entity_type', 'comment')
      ->condition('g.user_id', $uid)->condition('g.value', 0, '>');
    $m['up_given'] = (int) $given->countQuery()->execute()->fetchField();

    // Meiste Antworten auf eine eigene Frage.
    $answers = $this->database->select('node_field_data', 'n');
    $answers->innerJoin('comment_field_data', 'c', "c.entity_id = n.nid AND c.entity_type = 'node' AND c.status = 1 AND c.default_langcode = 1");
    $answers->condition('n.uid', $uid)->condition('n.type', 'question')->condition('n.status', 1)->condition('n.default_langcode', 1);
    $answers->addExpression('COUNT(c.cid)', 'n');
    $answers->groupBy('n.nid');
    foreach ($answers->execute() as $row) {
      $m['best_question_answers'] = max($m['best_question_answers'], (int) $row->n);
    }

    // Veranstaltungen, Ausschreibungen, FAQ-Einträge.
    $nodes = $this->database->select('node_field_data', 'x')->fields('x', ['type'])
      ->condition('x.uid', $uid)->condition('x.status', 1)->condition('x.default_langcode', 1)
      ->condition('x.type', ['event', 'tender', 'faq', 'guide'], 'IN');
    $nodes->addExpression('COUNT(*)', 'n');
    $nodes->groupBy('x.type');
    $map = ['event' => 'events', 'tender' => 'tenders', 'faq' => 'faq', 'guide' => 'guides'];
    foreach ($nodes->execute() as $row) {
      $m[$map[$row->type]] = (int) $row->n;
    }

    $m['profile_complete'] = $this->profileComplete($uid) ? 1 : 0;
    return $m;
  }

  /**
   * Profil gilt als ausgefüllt bei mindestens zwei Angaben (oder Bild).
   */
  private function profileComplete(int $uid): bool {
    $user = $this->entityTypeManager->getStorage('user')->load($uid);
    if (!$user) {
      return FALSE;
    }
    $filled = 0;
    foreach (['field_dc_company', 'field_dc_role', 'field_dc_social', 'user_picture'] as $name) {
      if ($user->hasField($name) && !$user->get($name)->isEmpty()) {
        $filled++;
      }
    }
    return $filled >= 2;
  }

}
