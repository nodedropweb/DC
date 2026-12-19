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
    $this->installSchema('dc_community', ['dc_badge_award', 'dc_user_project']);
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
    $this->assertSame('reply', $items[0]['kind']);
    $this->assertSame(2, $bell->unreadCount($asker));
    $this->assertSame(1, $bell->unreadCount($other));

    $this->assertSame('/comment/' . $c1->id(), explode('#', (string) $bell->open($asker, (int) $n1->id()))[0]);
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

  public function testTextsTellWhoRepliedToWhat(): void {
    $asker = $this->user('frager');
    $third = $this->user('dritter');
    [$q, $answer] = $this->reply('Wer antwortet?', $asker);
    $reply = Comment::create(['entity_type' => 'node', 'entity_id' => $q->id(), 'field_name' => 'comments', 'comment_type' => 'answer', 'uid' => $third->id(), 'status' => 1, 'subject' => 'R', 'pid' => $answer->id()]);
    $reply->save();
    // Der Fragende hat die erste Antwort selbst geschrieben (Hilfsfunktion) und bekommt Meldungen zu beiden.
    $this->notify($asker, $answer);
    $this->notify($asker, $reply);
    $bell = $this->container->get('dc_bell.bell');
    $this->assertSame('Jemand hat auf deine Antwort geantwortet in „Wer antwortet?“', $bell->items($asker)[0]['text']);
    $this->assertSame('Neue Antwort auf deine Frage „Wer antwortet?“', $bell->items($asker)[1]['text']);
    $this->notify($third, $answer);
    $this->assertSame('Neue Antwort auf „Wer antwortet?“', $bell->items($third)[0]['text'], 'Wer nur folgt, bekommt die allgemeine Fassung.');
  }

  public function testAwardingABadgeNotifiesOnlyTheRecipientThroughDanse(): void {
    $ann = $this->user('ann');
    $ben = $this->user('ben');
    $badge = (string) array_key_first(\Drupal\dc_community\Badge\BadgeCatalog::all());
    $this->assertTrue($this->container->get('dc_community.badges')->award((int) $ann->id(), $badge, TRUE));
    $this->container->get('danse.service')->createNotifications();
    $bell = $this->container->get('dc_bell.bell');
    $items = $bell->items($ann);
    $this->assertCount(1, $items);
    $this->assertSame('badge', $items[0]['kind']);
    $this->assertStringStartsWith('Das Team hat dir das Abzeichen „', $items[0]['text'], 'Von Hand vergeben: Hinweis auf das Team.');
    $this->assertStringContainsString('/abzeichen/' . $badge, $items[0]['url']);
    $this->assertSame([], $bell->items($ben), 'Andere Mitglieder erfahren nichts.');
    $this->assertSame('/abzeichen/' . $badge, $bell->open($ann, $items[0]['id']));
    $this->assertSame(0, $bell->unreadCount($ann));
    // Zweiter Aufruf vergibt nicht erneut und meldet nichts Neues.
    $this->assertFalse($this->container->get('dc_community.badges')->award((int) $ann->id(), $badge, TRUE));
    $this->container->get('danse.service')->createNotifications();
    $this->assertCount(1, $bell->items($ann));
  }

  public function testAutomaticBadgeCongratulatesWithReasonAndPicture(): void {
    $ann = $this->user('ann');
    $this->assertTrue($this->container->get('dc_community.badges')->award((int) $ann->id(), 'erste_frage', FALSE));
    $this->container->get('danse.service')->createNotifications();
    $item = $this->container->get('dc_bell.bell')->items($ann)[0];
    $this->assertSame('Herzlichen Glückwunsch! Du hast das Abzeichen „Erste Frage“ erhalten, weil du die erste Frage gestellt hast.', $item['text']);
    $this->assertStringEndsWith('/badges/art/erste_frage.svg', $item['icon']);
  }

  public function testReasonOnlyForSimpleDescriptions(): void {
    $this->assertSame('weil du die erste Frage gestellt hast', \Drupal\dc_bell\Bell::reason('Hat die erste Frage gestellt.'));
    $this->assertSame('weil du das Profil ausgefüllt hast', \Drupal\dc_bell\Bell::reason('Hat das Profil ausgefüllt (mindestens zwei Angaben oder ein Bild).'));
    $this->assertSame('', \Drupal\dc_bell\Bell::reason('Gold-Stufe der Reputation.'));
    $this->assertSame('', \Drupal\dc_bell\Bell::reason(''));
    $this->assertSame('', \Drupal\dc_bell\Bell::reason('Hat ein Konto und darf mitmachen.'), 'Kein Grund, wenn der Satz nicht zur einfachen Form passt.');
    $this->assertSame('weil du die erste positive Bewertung erhalten hast', \Drupal\dc_bell\Bell::reason('Hat die erste positive Bewertung erhalten.'));
  }

  public function testAcceptedAnswerAndHelpfulVotesNotifyTheAuthorOnly(): void {
    $asker = $this->user('frager');
    $author = $this->user('antworter');
    $voter = $this->user('waehler');
    $q = Node::create(['type' => 'question', 'title' => 'Lösung gesucht', 'uid' => $asker->id(), 'status' => 1]);
    $q->save();
    $answer = Comment::create(['entity_type' => 'node', 'entity_id' => $q->id(), 'field_name' => 'comments', 'comment_type' => 'answer', 'uid' => $author->id(), 'status' => 1, 'subject' => 'A']);
    $answer->save();
    $this->container->get('dc_community.accepted_answer')->accept($q, $answer, $asker);
    $voting = $this->container->get('dc_community.voting');
    $voting->cast($answer, $voter, 1);
    $voting->cast($answer, $this->user('zweiter'), 1);
    $this->container->get('danse.service')->createNotifications();
    $bell = $this->container->get('dc_bell.bell');
    $texts = array_column(array_filter($bell->items($author), static fn (array $i): bool => $i['kind'] !== 'badge'), 'text');
    sort($texts);
    $this->assertSame([
      'Deine Antwort auf „Lösung gesucht“ wurde hilfreich bewertet.',
      'Gute Nachrichten: Deine Antwort auf „Lösung gesucht“ wurde als Lösung angenommen.',
    ], $texts, 'Angenommen und erste Stimme werden gemeldet, die zweite Stimme (Summe 2) nicht.');
    $notBadges = static fn (array $items): array => array_values(array_filter($items, static fn (array $i): bool => $i['kind'] !== 'badge'));
    $this->assertSame([], $notBadges($bell->items($asker)), 'Wer annimmt, bekommt keine Anerkennung.');
    $this->assertSame([], $notBadges($bell->items($voter)));
    // Selbst angenommen: keine Meldung an sich selbst.
    [$q2, $own] = $this->reply('Eigene Lösung', $author);
    $this->container->get('dc_community.accepted_answer')->accept($q2, $own, $author);
    $this->container->get('danse.service')->createNotifications();
    $this->assertCount(2, array_filter($bell->items($author), static fn (array $i): bool => $i['kind'] !== 'badge'));
    // Die Anerkennung geschieht nebenbei auch mit automatisch vergebenen Abzeichen (Anwärter, Erste Antwort …).
    $this->assertNotEmpty(array_filter($bell->items($author), static fn (array $i): bool => $i['kind'] === 'badge'));
  }

}
