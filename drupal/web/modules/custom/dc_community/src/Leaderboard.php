<?php

declare(strict_types=1);

namespace Drupal\dc_community;

use Drupal\Core\Database\Connection;
use Drupal\user\UserDataInterface;

/**
 * Bestenliste: Reputation aller Mitglieder, gesamt oder aus einem Zeitraum (ADR-0057).
 *
 * Es wird nichts gespeichert, alles kommt zur Abfragezeit aus den vorhandenen Stimmen und
 * akzeptierten Antworten, mit denselben Regeln wie `Reputation` (Stimmen auf eigene Beiträge
 * und Selbst-Akzeptierung zählen nie). Wer sich im Profil ausblendet, taucht nicht auf;
 * gesperrte Konten und Konten ohne Punkte ebenfalls nicht.
 */
class Leaderboard {

  public const DATA_MODULE = 'dc_community';
  public const DATA_HIDDEN = 'leaderboard_hidden';

  /** Zeitraum-Schlüssel (Adresse) => [Beschriftung, Tage; 0 = gesamt]. */
  public const PERIODS = [
    'gesamt' => ['Gesamt', 0],
    'monat' => ['Letzte 30 Tage', 30],
    'woche' => ['Letzte 7 Tage', 7],
  ];

  public function __construct(
    private readonly Connection $database,
    private readonly ReputationCalculator $calculator,
    private readonly UserDataInterface $userData,
  ) {}

  public function isHidden(int $uid): bool {
    return (bool) $this->userData->get(self::DATA_MODULE, $uid, self::DATA_HIDDEN);
  }

  public function setHidden(int $uid, bool $hidden): void {
    if ($hidden) {
      $this->userData->set(self::DATA_MODULE, $uid, self::DATA_HIDDEN, 1);
    }
    else {
      $this->userData->delete(self::DATA_MODULE, $uid, self::DATA_HIDDEN);
    }
  }

  /**
   * @return list<array{rank:int,uid:int,name:string,score:int,up:int,accepted:int}>
   */
  public function top(string $period, int $now, int $limit = 50): array {
    $days = self::PERIODS[$period][1] ?? 0;
    $since = $days > 0 ? $now - $days * 86400 : 0;

    $votes = $this->database->select('votingapi_vote', 'v');
    $votes->innerJoin('comment_field_data', 'c', 'c.cid = v.entity_id AND c.default_langcode = 1');
    $votes->fields('c', ['uid']);
    $votes->condition('v.type', VoteManager::VOTE_TYPE)
      ->condition('v.entity_type', 'comment')
      ->condition('c.uid', 0, '>')
      ->where('v.user_id <> c.uid');
    if ($since > 0) {
      $votes->condition('v.timestamp', $since, '>=');
    }
    $votes->addExpression('SUM(CASE WHEN v.value > 0 THEN 1 ELSE 0 END)', 'up');
    $votes->addExpression('SUM(CASE WHEN v.value < 0 THEN 1 ELSE 0 END)', 'down');
    $votes->groupBy('c.uid');

    $accepted = $this->database->select('node_field_data', 'n');
    $accepted->innerJoin('comment_field_data', 'c', 'c.cid = n.' . AcceptedAnswer::FIELD . ' AND c.default_langcode = 1');
    $accepted->fields('c', ['uid']);
    $accepted->condition('n.default_langcode', 1)->condition('c.uid', 0, '>')->where('c.uid <> n.uid');
    if ($since > 0) {
      // Es wird nicht gespeichert, wann akzeptiert wurde: im Zeitraum zählt die Antwort, die darin geschrieben wurde.
      $accepted->condition('c.created', $since, '>=');
    }
    $accepted->addExpression('COUNT(*)', 'accepted');
    $accepted->groupBy('c.uid');

    $stats = [];
    foreach ($votes->execute() as $row) {
      $stats[(int) $row->uid] = ['up' => (int) $row->up, 'down' => (int) $row->down, 'accepted' => 0];
    }
    foreach ($accepted->execute() as $row) {
      $stats[(int) $row->uid] ??= ['up' => 0, 'down' => 0, 'accepted' => 0];
      $stats[(int) $row->uid]['accepted'] = (int) $row->accepted;
    }
    if (!$stats) {
      return [];
    }
    $names = $this->database->select('users_field_data', 'u')
      ->fields('u', ['uid', 'name'])->condition('u.uid', array_keys($stats), 'IN')
      ->condition('u.status', 1)->condition('u.default_langcode', 1)
      ->execute()->fetchAllKeyed();
    $hidden = $this->userData->get(self::DATA_MODULE, NULL, self::DATA_HIDDEN) ?: [];

    $rows = [];
    foreach ($stats as $uid => $s) {
      if (!isset($names[$uid]) || !empty($hidden[$uid])) {
        continue;
      }
      $score = $this->calculator->score($s['up'], $s['down'], $s['accepted']);
      if ($score > 0) {
        $rows[] = ['uid' => $uid, 'name' => (string) $names[$uid], 'score' => $score, 'up' => $s['up'], 'accepted' => $s['accepted']];
      }
    }
    usort($rows, static fn (array $a, array $b): int => [$b['score'], $a['name']] <=> [$a['score'], $b['name']]);
    $rows = array_slice($rows, 0, $limit);
    $rank = 0;
    $previous = NULL;
    foreach ($rows as $i => &$row) {
      // Gleiche Punkte teilen sich den Rang.
      $rank = $row['score'] === $previous ? $rank : $i + 1;
      $previous = $row['score'];
      $row = ['rank' => $rank] + $row;
    }
    return $rows;
  }

}
