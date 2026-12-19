<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_community\Kernel;

use Drupal\comment\Entity\Comment;
use Drupal\comment\Entity\CommentType;
use Drupal\comment\Plugin\Field\FieldType\CommentItemInterface;
use Drupal\dc_community\AcceptedAnswer;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel-Test: Moderation setzt Lösung, „gelöst“ ohne Antwort und „hilfreich“ (ADR-0049).
 *
 */

#[Group('dc_community')]
#[RunTestsInSeparateProcesses]
final class SolvedHelpfulKernelTest extends KernelTestBase {

  protected static $modules = ['system', 'user', 'field', 'text', 'filter', 'node', 'comment', 'votingapi', 'dc_community'];

  private User $asker;
  private User $author;
  private User $stranger;
  private User $moderator;
  private Node $question;
  private Comment $answer;
  private AcceptedAnswer $service;

  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('comment');
    $this->installEntitySchema('vote');
    $this->installEntitySchema('vote_result');
    $this->installSchema('comment', ['comment_entity_statistics']);
    $this->installSchema('user', ['users_data']);
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['system', 'node', 'comment', 'votingapi', 'dc_community']);
    NodeType::create(['type' => 'question', 'name' => 'Frage'])->save();
    CommentType::create(['id' => 'answer', 'label' => 'Antwort', 'target_entity_type_id' => 'node'])->save();
    FieldStorageConfig::create(['field_name' => 'comments', 'entity_type' => 'node', 'type' => 'comment', 'settings' => ['comment_type' => 'answer']])->save();
    FieldConfig::create(['field_name' => 'comments', 'entity_type' => 'node', 'bundle' => 'question', 'label' => 'Antworten', 'default_value' => [['status' => \Drupal\comment\CommentingStatus::Open->value]]])->save();
    User::create(['name' => 'anon-placeholder', 'status' => 0])->save();
    Role::create(['id' => 'authenticated', 'label' => 'auth'])->save();
    \Drupal\user\Entity\Role::load('authenticated')?->grantPermissions(['accept answers'])->save();
    $this->container->get('module_handler')->loadInclude('dc_community', 'install');
    $this->asker = $this->user('asker');
    $this->author = $this->user('author');
    $this->stranger = $this->user('stranger');
    $this->moderator = $this->user('mod');
    dc_community_ensure_moderator_role();
    $this->moderator->addRole('moderator');
    $this->moderator->save();
    $this->question = Node::create(['type' => 'question', 'title' => 'Frage', 'uid' => $this->asker->id()]);
    $this->question->save();
    $this->answer = $this->answer($this->author);
    $this->service = $this->container->get('dc_community.accepted_answer');
  }

  private function user(string $name): User {
    $u = User::create(['name' => $name, 'status' => 1]);
    $u->save();
    return $u;
  }

  private function answer(User $by): Comment {
    $c = Comment::create([
      'entity_type' => 'node', 'entity_id' => $this->question->id(), 'field_name' => 'comments',
      'comment_type' => 'answer', 'uid' => $by->id(), 'status' => 1, 'subject' => 'A',
    ]);
    $c->save();
    return $c;
  }

  public function testModeratorRoleHasOnlyTheNewPermissions(): void {
    $role = Role::load('moderator');
    $this->assertEqualsCanonicalizing([AcceptedAnswer::PERM_MODERATE, AcceptedAnswer::PERM_HELPFUL, 'grant badges'], $role->getPermissions());
    $this->assertFalse(dc_community_ensure_moderator_role(), 'Zweiter Aufruf legt nichts neu an.');
  }

  public function testModeratorMayAcceptAndUnacceptAnyQuestion(): void {
    $this->service->accept($this->question, $this->answer, $this->moderator);
    $this->assertSame((int) $this->answer->id(), $this->service->get(Node::load($this->question->id())));
    $this->service->unaccept(Node::load($this->question->id()), $this->moderator);
    $this->assertNull($this->service->get(Node::load($this->question->id())));
    $this->expectException(\InvalidArgumentException::class);
    $this->service->accept($this->question, $this->answer, $this->stranger);
  }

  public function testSolvedWithoutAnswerByAskerOrModeratorOnly(): void {
    $this->assertFalse($this->service->isSolved($this->question));
    $this->service->setSolved($this->question, TRUE, $this->asker);
    $question = Node::load($this->question->id());
    $this->assertTrue($this->service->isSolved($question));
    $this->assertNull($this->service->get($question), 'Keine Antwort akzeptiert.');
    $this->service->setSolved($question, FALSE, $this->moderator);
    $this->assertFalse($this->service->isSolved(Node::load($this->question->id())));
    $this->expectException(\InvalidArgumentException::class);
    $this->service->setSolved($question, TRUE, $this->stranger);
  }

  public function testAcceptedAnswerCountsAsSolved(): void {
    $this->service->accept($this->question, $this->answer, $this->asker);
    $this->assertTrue($this->service->isSolved(Node::load($this->question->id())));
    $this->assertFalse($this->service->isManuallySolved(Node::load($this->question->id())));
  }

  public function testHelpfulRules(): void {
    $this->assertTrue($this->service->mayMarkHelpful($this->answer, $this->asker), 'Fragesteller auf eigener Frage');
    $this->assertTrue($this->service->mayMarkHelpful($this->answer, $this->moderator));
    $this->assertFalse($this->service->mayMarkHelpful($this->answer, $this->stranger));
    $this->assertFalse($this->service->mayMarkHelpful($this->answer, $this->author), 'Nie die eigene Antwort');
    $this->assertFalse($this->service->mayMarkHelpful($this->answer, User::getAnonymousUser()));
    $this->service->setHelpful($this->answer, TRUE, $this->moderator);
    $this->assertTrue($this->service->isHelpful(Comment::load($this->answer->id())));
    $this->service->setHelpful(Comment::load($this->answer->id()), FALSE, $this->asker);
    $this->assertFalse($this->service->isHelpful(Comment::load($this->answer->id())));
    $this->expectException(\InvalidArgumentException::class);
    $this->service->setHelpful($this->answer, TRUE, $this->stranger);
  }

  public function testNoOneIsRecordedAsMarker(): void {
    $this->service->setHelpful($this->answer, TRUE, $this->moderator);
    $columns = array_keys(\Drupal::database()->schema()->findTables('comment_field_data') ? (array) \Drupal::database()->select('comment_field_data', 'c')->fields('c')->range(0, 1)->execute()->fetchAssoc() : []);
    $this->assertContains('dc_helpful', $columns);
    $this->assertNotContains('dc_helpful_by', $columns);
  }

}
