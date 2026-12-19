<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_community\Kernel;

use Drupal\comment\Entity\Comment;
use Drupal\comment\Entity\CommentType;
use Drupal\comment\Plugin\Field\FieldType\CommentItemInterface;
use Drupal\dc_community\Controller\VoteController;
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
 * Kernel-Test: Theme-Rendering der Vote-Komponente und Controller-Logik.
 *
 */

#[Group('dc_community')]
#[RunTestsInSeparateProcesses]
final class VoteUiKernelTest extends KernelTestBase {

  protected static $modules = [
    'system', 'user', 'field', 'text', 'filter', 'node', 'comment', 'block', 'path_alias', 'votingapi', 'dc_community',
  ];

  private User $asker;
  private User $author;
  private User $voter;
  private Node $question;
  private Comment $answer;

  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('path_alias');
    $this->installEntitySchema('node');
    $this->installEntitySchema('comment');
    $this->installEntitySchema('vote');
    $this->installEntitySchema('vote_result');
    $this->installSchema('comment', ['comment_entity_statistics']);
    $this->container->get('state')->set('comment.maintain_entity_statistics', TRUE);
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['system', 'node', 'comment', 'votingapi', 'dc_community']);
    $this->container->get('router.builder')->rebuild();

    $this->container->get('theme_installer')->install(['dc_theme']);
    $this->config('system.theme')->set('default', 'dc_theme')->save();
    $this->container->get('theme.manager')->setActiveTheme(
      $this->container->get('theme.initialization')->initTheme('dc_theme')
    );

    NodeType::create(['type' => 'question', 'name' => 'Frage'])->save();
    CommentType::create(['id' => 'answer', 'label' => 'Antwort', 'target_entity_type_id' => 'node'])->save();
    FieldStorageConfig::create(['field_name' => 'comments', 'entity_type' => 'node', 'type' => 'comment', 'settings' => ['comment_type' => 'answer']])->save();
    FieldConfig::create([
      'field_name' => 'comments', 'entity_type' => 'node', 'bundle' => 'question', 'label' => 'Antworten',
      'default_value' => [['status' => \Drupal\comment\CommentingStatus::Open->value]],
    ])->save();

    foreach (['authenticated'] as $rid) {
      Role::create(['id' => $rid, 'label' => $rid])->save();
    }
    \Drupal\user\Entity\Role::load('authenticated')?->grantPermissions(['vote on answers', 'accept answers', 'access comments', 'access content'])->save();
    \Drupal\user\Entity\Role::load('anonymous')?->grantPermissions(['access comments', 'access content'])->save();

    User::create(['name' => 'anon', 'status' => 0])->save();
    $this->asker = $this->makeUser('asker');
    $this->author = $this->makeUser('author');
    $this->voter = $this->makeUser('voter');
    $this->question = Node::create(['type' => 'question', 'title' => 'Frage', 'uid' => $this->asker->id()]);
    $this->question->save();
    $this->answer = Comment::create([
      'entity_type' => 'node', 'entity_id' => $this->question->id(), 'field_name' => 'comments',
      'comment_type' => 'answer', 'uid' => $this->author->id(), 'status' => 1, 'subject' => 'Antwort',
    ]);
    $this->answer->save();
  }

  private function setCurrentUser(\Drupal\Core\Session\AccountInterface $user): void {
    $this->container->get('current_user')->setAccount($user);
  }

  private function makeUser(string $name): User {
    $user = User::create(['name' => $name, 'status' => 1]);
    $user->save();
    return $user;
  }

  private function renderAs(User $user): string {
    $this->setCurrentUser($user);
    $build = $this->container->get('entity_type.manager')->getViewBuilder('comment')->view($this->answer);
    return (string) $this->container->get('renderer')->renderRoot($build);
  }

  public function testAnonymousSeesTotalButNoButtons(): void {
    $html = $this->renderAs(User::getAnonymousUser());
    $this->assertStringContainsString('vote-buttons__total', $html);
    $this->assertStringNotContainsString('<button', $html);
  }

  public function testAuthorCannotVoteOnOwnAnswer(): void {
    $this->assertStringNotContainsString('<button', $this->renderAs($this->author));
  }

  public function testVoterSeesVoteButtonsWithCsrfProtectedPostForms(): void {
    $html = $this->renderAs($this->voter);
    $this->assertStringContainsString('Hilfreich', $html);
    $this->assertStringContainsString('method="post"', $html);
    $this->assertStringContainsString('token=', $html, 'CSRF-Token in der Ziel-URL.');
    $this->assertStringNotContainsString('vote-buttons__accept', $html, 'Nur der Fragesteller darf akzeptieren.');
  }

  public function testAskerSeesAcceptButton(): void {
    $this->assertStringContainsString('vote-buttons__accept', $this->renderAs($this->asker));
  }

  public function testControllerVoteAcceptAndAccessRules(): void {
    $controller = VoteController::create($this->container);
    $this->setCurrentUser($this->voter);
    $controller->vote($this->answer, 'up');
    $voting = $this->container->get('dc_community.voting');
    $this->assertSame(1, $voting->total($this->answer));
    $this->assertSame(1, $voting->current($this->answer, (int) $this->voter->id()));
    $controller->vote($this->answer, 'clear');
    $this->assertSame(0, $voting->total($this->answer));

    // Fremder darf nicht akzeptieren: Meldung statt Änderung.
    $controller->accept($this->answer);
    $this->assertNull($this->container->get('dc_community.accepted_answer')->get(Node::load($this->question->id())));
    $this->setCurrentUser($this->asker);
    $controller->accept($this->answer);
    $this->assertSame((int) $this->answer->id(), $this->container->get('dc_community.accepted_answer')->get(Node::load($this->question->id())));
    $this->assertStringContainsString('comment--accepted', $this->renderAs($this->voter));
  }

  public function testVoteChangeInvalidatesRenderedTotal(): void {
    $before = $this->renderAs($this->voter);
    $this->container->get('dc_community.voting')->cast($this->answer, $this->asker, 1);
    $after = $this->renderAs($this->voter);
    $this->assertNotSame($before, $after);
    $this->assertMatchesRegularExpression('/vote-buttons__total[^>]*>\s*1\s*</', $after);
  }

  /**
   * Regression: Die Anzeige hängt vom Nutzer ab, das muss der Cache wissen.
   *
   * Ohne den Kontext `user` würde der Render-Cache die Buttons des ersten
   * Betrachters an alle ausliefern (im Browser beobachtet).
   */
  public function testRenderedAnswerDeclaresUserCacheContext(): void {
    $this->setCurrentUser($this->voter);
    $build = $this->container->get('entity_type.manager')->getViewBuilder('comment')->view($this->answer);
    $this->container->get('renderer')->renderRoot($build);
    $this->assertContains('user', $build['#cache']['contexts'], 'Der Kontext user bubbelt bis zur Antwort hoch.');
    $this->assertContains('dc_community:votes:' . $this->answer->id(), $build['#cache']['tags']);
  }

  /**
   * Akzeptierte Antwort zuerst, dann höher bewertete, dann ältere.
   */
  public function testAnswersAreSortedAcceptedThenVotesThenAge(): void {
    $make = function (string $name): Comment {
      $c = Comment::create([
        'entity_type' => 'node', 'entity_id' => $this->question->id(), 'field_name' => 'comments',
        'comment_type' => 'answer', 'uid' => $this->makeUser($name)->id(), 'status' => 1, 'subject' => $name,
      ]);
      $c->save();
      return $c;
    };
    $second = $make('zweite');
    $third = $make('dritte');
    $votes = $this->container->get('dc_community.voting');
    $votes->cast($third, $this->voter, 1);
    $this->question->set('dc_accepted_comment', $second->id())->save();

    $order = $this->answerOrder();
    $this->assertSame([(int) $second->id(), (int) $third->id(), (int) $this->answer->id()], $order, 'akzeptiert, bewertet, ältere');

    $this->question->set('dc_accepted_comment', NULL)->save();
    $this->assertSame([(int) $third->id(), (int) $this->answer->id(), (int) $second->id()], $this->answerOrder(), 'ohne Akzeptanz: Bewertung, dann Alter');
  }

  /**
   * IDs der Antworten in Anzeigereihenfolge.
   */
  private function answerOrder(): array {
    $this->setCurrentUser($this->voter);
    if (!\Drupal\Core\Entity\Entity\EntityViewDisplay::load('node.question.default')) {
      \Drupal\Core\Entity\Entity\EntityViewDisplay::create([
      'targetEntityType' => 'node', 'bundle' => 'question', 'mode' => 'default', 'status' => TRUE,
    ])->setComponent('comments', ['type' => 'comment_default', 'weight' => 20, 'label' => 'hidden', 'settings' => ['view_mode' => 'default', 'pager_id' => 0]])->save();
    }
    $vb = $this->container->get('entity_type.manager')->getViewBuilder('node');
    $node = Node::load($this->question->id());
    $build = $vb->view($node, 'full');
    $build = $vb->build($build);
    $items = $build['comments'][0]['comments'] ?? [];
    $items = array_filter($items, static fn ($i, $k) => is_array($i) && isset($i['#comment']), ARRAY_FILTER_USE_BOTH);
    uasort($items, static fn ($a, $b) => $a['#weight'] <=> $b['#weight']);
    return array_map(static fn ($i) => (int) $i['#comment']->id(), array_values($items));
  }

}
