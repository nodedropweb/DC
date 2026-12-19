<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_community\Kernel;

use Drupal\comment\Entity\Comment;
use Drupal\comment\Entity\CommentType;
use Drupal\comment\Plugin\Field\FieldType\CommentItemInterface;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\user\Entity\User;
use Drupal\votingapi\Entity\Vote;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel-Test: Votes, Akzeptierung, Reputation und Datenschutz-Verhalten.
 *
 */

#[Group('dc_community')]
#[RunTestsInSeparateProcesses]
final class CommunityKernelTest extends KernelTestBase {

  protected static $modules = [
    'system', 'user', 'field', 'text', 'filter', 'node', 'comment', 'votingapi', 'dc_community',
  ];

  private User $asker;
  private User $author;
  private User $voter;
  private Node $question;
  private Comment $answer;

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
    FieldStorageConfig::create([
      'field_name' => 'comments', 'entity_type' => 'node', 'type' => 'comment',
      'settings' => ['comment_type' => 'answer'],
    ])->save();
    FieldConfig::create([
      'field_name' => 'comments', 'entity_type' => 'node', 'bundle' => 'question',
      'label' => 'Antworten', 'default_value' => [['status' => \Drupal\comment\CommentingStatus::Open->value]],
    ])->save();

    User::create(['name' => 'anon-placeholder', 'status' => 0])->save();
    $this->asker = $this->makeUser('asker');
    $this->author = $this->makeUser('author');
    $this->voter = $this->makeUser('voter');
    $this->question = Node::create(['type' => 'question', 'title' => 'Frage', 'uid' => $this->asker->id()]);
    $this->question->save();
    $this->answer = Comment::create([
      'entity_type' => 'node', 'entity_id' => $this->question->id(), 'field_name' => 'comments',
      'comment_type' => 'answer', 'uid' => $this->author->id(), 'status' => 1,
      'subject' => 'A',
    ]);
    $this->answer->save();
  }

  private function makeUser(string $name): User {
    $user = User::create(['name' => $name, 'status' => 1]);
    $user->save();
    return $user;
  }

  public function testVoteReplacesPreviousAndSums(): void {
    $voting = $this->container->get('dc_community.voting');
    $voting->cast($this->answer, $this->voter, 1);
    $voting->cast($this->answer, $this->voter, 1);
    $this->assertSame(1, $voting->total($this->answer), 'Ein Votum je Nutzer.');
    $voting->cast($this->answer, $this->voter, -1);
    $this->assertSame(-1, $voting->total($this->answer));
    $voting->retract($this->answer, $this->voter);
    $this->assertSame(0, $voting->total($this->answer));
  }

  public function testRejectsInvalidVotes(): void {
    $voting = $this->container->get('dc_community.voting');
    foreach ([
      [$this->author, 1, 'Selbstbewertung'],
      [User::getAnonymousUser(), 1, 'anonym'],
      [$this->voter, 5, 'Wert'],
    ] as [$user, $value, $why]) {
      try {
        $voting->cast($this->answer, $user, $value);
        $this->fail("Erwartet: Ablehnung ($why).");
      }
      catch (\InvalidArgumentException) {
        $this->addToAssertionCount(1);
      }
    }
  }

  public function testNoIpDerivedDataStored(): void {
    Vote::create([
      'type' => 'dc_updown', 'entity_type' => 'comment', 'entity_id' => $this->answer->id(),
      'value' => 1, 'user_id' => $this->voter->id(),
    ])->save();
    $sources = \Drupal::database()->select('votingapi_vote', 'v')->fields('v', ['vote_source'])->execute()->fetchCol();
    $this->assertSame(['dc'], $sources, 'Kein IP-Hash in der Datenbank.');
  }

  public function testAcceptOnlyByAskerAndOnOwnQuestion(): void {
    $accepted = $this->container->get('dc_community.accepted_answer');
    try {
      $accepted->accept($this->question, $this->answer, $this->voter);
      $this->fail('Fremder darf nicht akzeptieren.');
    }
    catch (\InvalidArgumentException) {
      $this->addToAssertionCount(1);
    }
    $other = Node::create(['type' => 'question', 'title' => 'Andere', 'uid' => $this->asker->id()]);
    $other->save();
    try {
      $accepted->accept($other, $this->answer, $this->asker);
      $this->fail('Antwort gehört zu anderer Frage.');
    }
    catch (\InvalidArgumentException) {
      $this->addToAssertionCount(1);
    }
    $accepted->accept($this->question, $this->answer, $this->asker);
    $this->assertSame((int) $this->answer->id(), $accepted->get(Node::load($this->question->id())));
    $accepted->unaccept($this->question, $this->asker);
    $this->assertNull($accepted->get(Node::load($this->question->id())));
  }

  public function testReputation(): void {
    $voting = $this->container->get('dc_community.voting');
    $accepted = $this->container->get('dc_community.accepted_answer');
    $rep = $this->container->get('dc_community.reputation');
    $this->assertSame(0, $rep->forUser((int) $this->author->id()));

    $voting->cast($this->answer, $this->voter, 1);
    $this->assertSame(10, $rep->forUser((int) $this->author->id()));
    $accepted->accept($this->question, $this->answer, $this->asker);
    $this->assertSame(25, $rep->forUser((int) $this->author->id()));
    $voting->cast($this->answer, $this->asker, -1);
    $this->assertSame(10 - 2 + 15, $rep->forUser((int) $this->author->id()));

    // Akzeptieren der eigenen Antwort bringt keine Punkte.
    $own = Comment::create([
      'entity_type' => 'node', 'entity_id' => $this->question->id(), 'field_name' => 'comments',
      'comment_type' => 'answer', 'uid' => $this->asker->id(), 'status' => 1, 'subject' => 'Eigene',
    ]);
    $own->save();
    $accepted->accept($this->question, $own, $this->asker);
    $this->assertSame(0, $rep->forUser((int) $this->asker->id()));
    $this->assertSame(10 - 2, $rep->forUser((int) $this->author->id()));
  }

  /**
   * Datenschutz: keine IP-Adresse am Kommentar.
   */
  public function testCommentStoresNoHostname(): void {
    $c = Comment::create([
      'entity_type' => 'node', 'entity_id' => $this->question->id(), 'field_name' => 'comments',
      'comment_type' => 'answer', 'uid' => $this->author->id(), 'status' => 1, 'subject' => 'B',
      'hostname' => '203.0.113.7',
    ]);
    $c->save();
    $this->assertSame('', (string) Comment::load($c->id())->getHostname());
  }

  /**
   * Löschkonzept: Stimmen eines gelöschten Kontos bleiben als anonyme Stimme (Summe unverändert).
   */
  public function testDeletingAccountAnonymizesItsVotes(): void {
    $voting = $this->container->get('dc_community.voting');
    $voting->cast($this->answer, $this->voter, 1);
    $this->assertSame(1, $voting->total($this->answer));
    $this->voter->delete();
    $votes = $this->container->get('entity_type.manager')->getStorage('vote')->loadByProperties(['entity_id' => $this->answer->id()]);
    $this->assertCount(1, $votes, 'Die Stimme bleibt.');
    $this->assertSame(0, (int) reset($votes)->getOwnerId(), 'Ohne Personenbezug.');
    $this->assertSame(1, $voting->total($this->answer), 'Summe unverändert.');
  }

  /**
   * Auskunft: Der Export enthält Konto, Beiträge, abgegebene Stimmen und Einstellungen.
   */
  public function testExportContainsAllPersonalDataOfAnAccount(): void {
    $this->container->get('dc_community.voting')->cast($this->answer, $this->voter, 1);
    $this->container->get('user.data')->set('dc_pf_matrix', (int) $this->voter->id(), 'enabled', 1);
    $voter = $this->container->get(\Drupal\dc_community\UserDataExporter::class)->export((int) $this->voter->id());
    $this->assertSame('voter', $voter['konto']['benutzername']);
    $this->assertCount(1, $voter['stimmen']);
    $this->assertSame(1, $voter['stimmen'][0]['wert']);
    $this->assertSame(1, (int) $voter['einstellungen_und_abos']['dc_pf_matrix']['enabled']);
    $author = $this->container->get(\Drupal\dc_community\UserDataExporter::class)->export((int) $this->author->id());
    $this->assertSame('Antwort', $author['beitraege'][0]['art']);
    $this->assertNull($this->container->get(\Drupal\dc_community\UserDataExporter::class)->export(9999));
  }

}
