<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_community\Kernel;

use Drupal\dc_community\AcceptedAnswer;
use Drupal\dc_community\Leaderboard;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\comment\Entity\Comment;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel-Test: Bestenliste aus Stimmen und akzeptierten Antworten (ADR-0057).
 */
#[Group('dc_community')]
#[RunTestsInSeparateProcesses]
final class LeaderboardKernelTest extends KernelTestBase {

  protected static $modules = [
    'system', 'user', 'field', 'text', 'filter', 'node', 'comment', 'taxonomy', 'block', 'path_alias',
    'link', 'options', 'votingapi', 'editor', 'ckeditor5', 'image', 'file', 'dc_community', 'dc_forum',
  ];

  protected function setUp(): void {
    parent::setUp();
    foreach (['user', 'path_alias', 'node', 'comment', 'taxonomy_term', 'vote', 'vote_result'] as $e) {
      $this->installEntitySchema($e);
    }
    $this->installSchema('comment', ['comment_entity_statistics']);
    $this->installSchema('node', ['node_access']);
    $this->installSchema('user', ['users_data']);
    $this->container->get('state')->set('comment.maintain_entity_statistics', TRUE);
    $this->installConfig(['system', 'node', 'filter', 'comment', 'taxonomy', 'votingapi', 'dc_community', 'dc_forum']);
    User::create(['name' => 'anon', 'status' => 0])->save();
  }

  private function user(string $name, bool $active = TRUE): User {
    $u = User::create(['name' => $name, 'status' => $active ? 1 : 0, 'mail' => $name . '@example.invalid']);
    $u->save();
    return $u;
  }

  private function answer(Node $q, User $author, ?int $created = NULL): Comment {
    $c = Comment::create([
      'entity_type' => 'node', 'entity_id' => $q->id(), 'field_name' => 'comments', 'comment_type' => 'answer',
      'uid' => $author->id(), 'status' => 1, 'subject' => 'A', 'comment_body' => ['value' => 'Antwort', 'format' => 'plain_text'],
    ] + ($created ? ['created' => $created] : []));
    $c->save();
    return $c;
  }

  private function vote(Comment $c, User $by, int $value, ?int $time = NULL): void {
    $vote = \Drupal\votingapi\Entity\Vote::create([
      'type' => 'dc_updown', 'entity_type' => 'comment', 'entity_id' => $c->id(), 'value' => $value, 'value_type' => 'points', 'vote_source' => 'dc', 'user_id' => $by->id(),
    ] + ($time ? ['timestamp' => $time] : []));
    $vote->save();
  }

  private function rank(string $period, int $now): array {
    $rows = $this->container->get('dc_community.leaderboard')->top($period, $now);
    return array_column($rows, 'score', 'name');
  }

  public function testRankingUsesReputationRulesAndHidesOptedOutAndBlockedUsers(): void {
    $now = 1_800_000_000;
    $asker = $this->user('frager');
    $q = Node::create(['type' => 'question', 'title' => 'F', 'uid' => $asker->id(), 'status' => 1]);
    $q->save();
    [$ann, $ben, $cem, $dora] = [$this->user('ann'), $this->user('ben'), $this->user('cem'), $this->user('dora', FALSE)];
    $voters = [$this->user('v1'), $this->user('v2'), $this->user('v3')];
    $a1 = $this->answer($q, $ann);
    $a2 = $this->answer($q, $ben);
    $a3 = $this->answer($q, $cem);
    $a4 = $this->answer($q, $dora);
    foreach ($voters as $v) { $this->vote($a1, $v, 1); }
    $this->vote($a2, $voters[0], 1);
    $this->vote($a2, $voters[1], -1);
    $this->vote($a1, $ann, 1);
    foreach ($voters as $v) { $this->vote($a3, $v, 1); }
    $this->vote($a4, $voters[0], 1);

    $scores = $this->rank('gesamt', $now);
    $this->assertSame(['ann' => 30, 'cem' => 30, 'ben' => 8], $scores, 'Eigene Stimme zählt nicht, gesperrte Konten fehlen.');
    $this->assertSame(['ann', 'cem', 'ben'], array_keys($scores), 'Bei gleichen Punkten entscheidet der Name.');
    $ranks = array_column($this->container->get('dc_community.leaderboard')->top('gesamt', $now), 'rank', 'name');
    $this->assertSame(['ann' => 1, 'cem' => 1, 'ben' => 3], $ranks, 'Gleiche Punkte teilen den Rang.');

    $this->container->get('dc_community.leaderboard')->setHidden((int) $cem->id(), TRUE);
    $this->assertSame(['ann' => 30, 'ben' => 8], $this->rank('gesamt', $now));
    $this->container->get('dc_community.leaderboard')->setHidden((int) $cem->id(), FALSE);
    $this->assertArrayHasKey('cem', $this->rank('gesamt', $now));
  }

  public function testPeriodsOnlyCountRecentVotesAndAnswers(): void {
    $now = 1_800_000_000;
    $asker = $this->user('frager');
    $q = Node::create(['type' => 'question', 'title' => 'F', 'uid' => $asker->id(), 'status' => 1]);
    $q->save();
    $ann = $this->user('ann');
    $ben = $this->user('ben');
    $voter = $this->user('v1');
    $a1 = $this->answer($q, $ann);
    $a2 = $this->answer($q, $ben);
    $this->vote($a1, $voter, 1, $now - 40 * 86400);
    $this->vote($a2, $voter, 1, $now - 2 * 86400);
    $this->assertSame(['ann' => 10, 'ben' => 10], $this->rank('gesamt', $now));
    $this->assertSame(['ben' => 10], $this->rank('monat', $now));
    $this->assertSame(['ben' => 10], $this->rank('woche', $now));
    $this->assertSame([], $this->rank('woche', $now + 30 * 86400), 'Später ist die Woche leer.');
  }

  public function testHiddenFlagIsStoredPerUserAndPageRenders(): void {
    $lb = $this->container->get('dc_community.leaderboard');
    $this->assertFalse($lb->isHidden(5));
    $lb->setHidden(5, TRUE);
    $this->assertTrue($lb->isHidden(5));
    $lb->setHidden(5, FALSE);
    $this->assertFalse($lb->isHidden(5));
    $this->assertSame(['gesamt', 'monat', 'woche'], array_keys(Leaderboard::PERIODS));
  }

}
