<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_bell\Kernel;

use Drupal\danse\Entity\Event;
use Drupal\danse\Entity\Notification;
use Drupal\comment\Entity\Comment;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel-Test: Glocke zeigt Danse-Benachrichtigungen auf der Seite (ADR-0058).
 */
#[Group('dc_bell')]
#[RunTestsInSeparateProcesses]
final class BellKernelTest extends KernelTestBase {

  protected static $modules = [
    'system', 'user', 'field', 'text', 'filter', 'node', 'comment', 'block', 'path_alias', 'link', 'options',
    'taxonomy', 'votingapi', 'editor', 'ckeditor5', 'image', 'file', 'dc_community', 'dc_forum',
    'advancedqueue', 'push_framework', 'danse', 'danse_content', 'dc_bell',
  ];

  protected function setUp(): void {
    // Die Aktionen des Push Framework bringen kein vollständiges Konfigurationsschema mit (Fremdmodul).
    $this->strictConfigSchema = FALSE;
    parent::setUp();
    foreach (['user', 'path_alias', 'node', 'comment', 'taxonomy_term', 'vote', 'vote_result', 'danse_event', 'danse_notification'] as $e) {
      $this->installEntitySchema($e);
    }
    $this->installSchema('comment', ['comment_entity_statistics']);
    $this->installSchema('node', ['node_access']);
    $this->installSchema('user', ['users_data']);
    $this->container->get('state')->set('comment.maintain_entity_statistics', TRUE);
    $this->installConfig(['system', 'node', 'filter', 'comment', 'taxonomy', 'votingapi', 'danse', 'dc_community', 'dc_forum']);
    Role::create(['id' => 'anonymous', 'label' => 'anon'])->save();
    Role::create(['id' => 'authenticated', 'label' => 'a'])->save();
    Role::load('authenticated')->grantPermissions(['access content', 'access comments'])->save();
    Role::load('anonymous')->grantPermissions(['access content', 'access comments'])->save();
    User::create(['name' => 'anon', 'status' => 0])->save();
  }

  private function user(string $name): User {
    $u = User::create(['name' => $name, 'status' => 1, 'mail' => $name . '@example.invalid']);
    $u->save();
    return $u;
  }

  /** @return array{0:Node,1:Comment} */
  private function reply(string $title, User $author): array {
    $q = Node::create(['type' => 'question', 'title' => $title, 'uid' => $author->id(), 'status' => 1]);
    $q->save();
    $c = Comment::create(['entity_type' => 'node', 'entity_id' => $q->id(), 'field_name' => 'comments', 'comment_type' => 'answer', 'uid' => $author->id(), 'status' => 1, 'subject' => 'A']);
    $c->save();
    return [$q, $c];
  }

  private function notify(User $for, Comment $c): Notification {
    $event = Event::create(['plugin' => 'content', 'topic' => 'create', 'reference' => 'comment-' . $c->id(), 'label' => 'x']);
    $event->save();
    $n = Notification::create(['event' => $event->id(), 'uid' => $for->id(), 'trigger' => 'x']);
    $n->save();
    return $n;
  }

  public function testBellListsOnlyOwnReadableNotificationsAndCountsUnread(): void {
    $asker = $this->user('frager');
    $other = $this->user('andere');
    $answerer = $this->user('antworter');
    [, $c1] = $this->reply('Wie geht das?', $answerer);
    [, $c2] = $this->reply("Zweite\nFrage", $answerer);
    $n1 = $this->notify($asker, $c1);
    $this->notify($asker, $c2);
    $this->notify($other, $c1);
    $bell = $this->container->get('dc_bell.bell');
    $items = $bell->items($asker);
    $this->assertCount(2, $items);
    $this->assertSame('Neue Antwort auf „Zweite Frage“', $items[0]['text'], 'Neueste zuerst, Zeilenumbruch im Titel entfernt.');
    $this->assertSame(2, $bell->unreadCount($asker));
    $this->assertSame(1, $bell->unreadCount($other));

    $this->assertSame((int) $c1->id(), $bell->open($asker, (int) $n1->id()));
    $this->assertSame(1, $bell->unreadCount($asker));
    $this->assertNull($bell->open($other, (int) $n1->id()), 'Fremde Benachrichtigung lässt sich nicht öffnen.');
    $this->assertSame(1, $bell->unreadCount($asker));
    $this->assertSame(1, $bell->markAllSeen($asker));
    $this->assertSame(0, $bell->unreadCount($asker));
    $this->assertSame(1, $bell->unreadCount($other), 'Fremder Stand bleibt unberührt.');
  }

  public function testUnpublishedOrDeletedAnswersDisappearAndAnonymousSeesNothing(): void {
    $asker = $this->user('frager');
    [, $c] = $this->reply('Offen?', $this->user('antworter'));
    $this->notify($asker, $c);
    $bell = $this->container->get('dc_bell.bell');
    $this->assertSame(1, $bell->unreadCount($asker));
    $c->setUnpublished()->save();
    $this->assertSame(0, $bell->unreadCount($asker));
    $c->delete();
    $this->assertSame([], $bell->items($asker));
    $this->assertSame([], $bell->items(User::getAnonymousUser()));
  }

  public function testInsertAndUpdateInvalidateTheUsersBellTag(): void {
    $asker = $this->user('frager');
    [, $c] = $this->reply('Cache?', $this->user('antworter'));
    $tag = \Drupal\dc_bell\Bell::cacheTag((int) $asker->id());
    $cache = \Drupal::cache('render');
    $cache->set('probe', 1, -1, [$tag]);
    $this->assertNotFalse($cache->get('probe'));
    $this->notify($asker, $c);
    $this->assertFalse($cache->get('probe'), 'Neue Benachrichtigung leert den Zwischenspeicher dieses Nutzers.');
  }

}
