<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_pf_matrix\Kernel;

use Drupal\comment\Entity\Comment;
use Drupal\comment\Entity\CommentType;
use Drupal\comment\Plugin\Field\FieldType\CommentItemInterface;
use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\danse\Entity\EventInterface;
use Drupal\danse\Entity\NotificationInterface;
use Drupal\danse\PayloadInterface;
use Drupal\dc_pf_matrix\MatrixBot;
use Drupal\dc_pf_matrix\Plugin\PushFrameworkChannel\DcMatrix;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\push_framework\ChannelPluginInterface;
use Drupal\user\Entity\User;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel-Test für Kanal, Opt-in, Nachrichteninhalt und Datenlöschung.
 *
 */

#[Group('dc_pf_matrix')]
#[RunTestsInSeparateProcesses]
final class MatrixChannelKernelTest extends KernelTestBase {

  protected static $modules = [
    'system', 'user', 'field', 'text', 'filter', 'node', 'comment', 'advancedqueue',
    'push_framework', 'danse', 'dc_pf_matrix',
  ];

  public static MockHandler $mock;
  public static array $history = [];

  public static function httpClient(): Client {
    self::$history = [];
    self::$mock = new MockHandler();
    $stack = HandlerStack::create(self::$mock);
    $stack->push(Middleware::history(self::$history));
    return new Client(['handler' => $stack]);
  }

  public function register(ContainerBuilder $container): void {
    parent::register($container);
    $container->register('http_client', Client::class)->setFactory([static::class, 'httpClient']);
  }

  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('comment');
    $this->installSchema('user', ['users_data']);
    $this->installSchema('comment', ['comment_entity_statistics']);
    $this->installConfig(['dc_pf_matrix', 'node', 'comment']);
    $this->setSetting('dc_matrix_api_url', 'http://synapse:8008');
    $this->setSetting('dc_matrix_server_name', 'example.test');
    $this->setSetting('dc_matrix_as_token', 'tok');
    $this->setSetting('dc_public_base_url', 'https://drupal.example.test');
  }

  /**
   * Beim Löschen eines Kontos wird die Matrix-Löschung vorgemerkt.
   */
  public function testDeletingAccountQueuesMatrixRemoval(): void {
    $user = User::create(['name' => 'geht', 'status' => 1]);
    $user->save();
    $uid = (int) $user->id();
    $this->container->get('user.data')->set('dc_pf_matrix', $uid, 'room_id', '!abc:example.test');
    $user->delete();
    $item = $this->container->get('queue')->get('dc_matrix_leave')->claimItem();
    $this->assertSame(['uid' => $uid, 'room' => '!abc:example.test'], $item->data);
  }

  private function channel(): DcMatrix {
    return $this->container->get('push_framework.channel.plugin.manager')->createInstance('dc_matrix');
  }

  private function bot(): MatrixBot {
    return $this->container->get('dc_pf_matrix.bot');
  }

  private function notificationFor(Comment $comment): NotificationInterface {
    $payload = $this->createMock(PayloadInterface::class);
    $payload->method('getEntity')->willReturn($comment);
    $event = $this->createMock(EventInterface::class);
    $event->method('getPayload')->willReturn($payload);
    $notification = $this->createMock(NotificationInterface::class);
    $notification->method('event')->willReturn($event);
    $notification->method('getEntityTypeId')->willReturn('danse_notification');
    $notification->method('id')->willReturn('77');
    return $notification;
  }

  private function question(string $title): Comment {
    NodeType::create(['type' => 'article', 'name' => 'Frage'])->save();
    CommentType::create(['id' => 'comment', 'label' => 'Antwort', 'target_entity_type_id' => 'node'])->save();
    FieldStorageConfig::create(['field_name' => 'comment', 'entity_type' => 'node', 'type' => 'comment', 'settings' => ['comment_type' => 'comment']])->save();
    FieldConfig::create(['field_name' => 'comment', 'entity_type' => 'node', 'bundle' => 'article', 'label' => 'Antworten'])->save();
    $this->container->get('comment.manager')->addBodyField('comment');
    $author = User::create(['name' => 'frager', 'mail' => 'f@example.invalid', 'status' => 1]);
    $author->save();
    $node = Node::create(['type' => 'article', 'title' => $title, 'uid' => $author->id(), 'comment' => ['status' => \Drupal\comment\CommentingStatus::Open->value]]);
    $node->save();
    $comment = Comment::create([
      'entity_type' => 'node', 'entity_id' => $node->id(), 'field_name' => 'comment', 'comment_type' => 'comment',
      'uid' => $author->id(), 'name' => 'GEHEIMER-AUTORNAME', 'status' => 1,
      'comment_body' => ['value' => 'GEHEIMER KOMMENTARTEXT', 'format' => 'plain_text'],
    ]);
    $comment->save();
    return $comment;
  }

  public function testChannelIsDiscoveredAndOnlyApplicableAfterOptIn(): void {
    $channel = $this->channel();
    $this->assertInstanceOf(ChannelPluginInterface::class, $channel);
    $this->assertSame('dc_pf_matrix.settings', $channel->getConfigName());
    $user = User::create(['name' => 'u', 'mail' => 'u@example.invalid', 'status' => 1]);
    $user->save();
    $this->assertFalse($channel->applicable($user), 'Opt-in: standardmäßig nicht zugestellt.');
    $this->bot()->setEnabledFor((int) $user->id(), TRUE);
    $this->assertTrue($channel->applicable($user));
  }

  public function testSendDeliversShortTextWithoutCommentBodyOrAuthor(): void {
    $comment = $this->question('Wie nutze ich Danse?');
    $recipient = User::create(['name' => 'empf', 'mail' => 'e@example.invalid', 'status' => 1]);
    $recipient->save();
    self::$mock->append(
      new Response(200, [], json_encode(['room_id' => '!r:example.test'])),
      new Response(200, [], json_encode(['event_id' => '$e'])),
    );

    // Wie im Betrieb: Das Push Framework übergibt die Nutzlast-Entität (den Kommentar), nicht die Benachrichtigung.
    $result = $this->channel()->send($recipient, $comment, ['de' => ['subject' => 'GEHEIMER KOMMENTARTEXT', 'body' => 'GEHEIMER-AUTORNAME']], 1);

    $this->assertSame(ChannelPluginInterface::RESULT_STATUS_SUCCESS, $result);
    $this->assertCount(2, self::$history);
    $sent = json_decode((string) self::$history[1]['request']->getBody(), TRUE)['body'];
    $this->assertStringStartsWith('Neue Antwort auf „Wie nutze ich Danse?“: ', $sent);
    $this->assertStringEndsWith('https://drupal.example.test/node/1', $sent, 'Feste öffentliche Basis-URL, auch im Cron/CLI.');
    $this->assertStringNotContainsString('GEHEIMER', $sent, 'Weder Kommentartext noch Autorname dürfen übertragen werden.');
    $this->assertSame(['@u' . $recipient->id() . ':example.test'], json_decode((string) self::$history[0]['request']->getBody(), TRUE)['invite']);
  }

  public function testSummarizerAlsoAcceptsTheDanseNotificationItself(): void {
    $comment = $this->question('Titel X');
    $text = $this->container->get('dc_pf_matrix.summarizer')->describe($this->notificationFor($comment));
    $this->assertSame('Neue Antwort auf „Titel X“: https://drupal.example.test/node/1', $text);
  }

  public function testSummarizerFallsBackToGenericTextForOtherEntities(): void {
    $user = User::create(['name' => 'x', 'mail' => 'x@example.invalid', 'status' => 1]);
    $user->save();
    $text = $this->container->get('dc_pf_matrix.summarizer')->describe($user);
    $this->assertSame('Neue Benachrichtigung bei Drupal Center: https://drupal.example.test/', $text);
  }

  public function testSendRetriesWhenUserHasNoMatrixAccountThenGivesUp(): void {
    $comment = $this->question('Frage');
    $recipient = User::create(['name' => 'ohne', 'mail' => 'o@example.invalid', 'status' => 1]);
    $recipient->save();
    $channel = $this->channel();
    $notification = $this->notificationFor($comment);

    self::$mock->append(new Response(403, [], '{"errcode":"M_FORBIDDEN"}'));
    $this->assertSame(ChannelPluginInterface::RESULT_STATUS_RETRY, $channel->send($recipient, $notification, [], 1));
    self::$mock->append(new Response(403, [], '{"errcode":"M_FORBIDDEN"}'));
    $this->assertSame(ChannelPluginInterface::RESULT_STATUS_FAILED, $channel->send($recipient, $notification, [], DcMatrix::MAX_ATTEMPTS));
  }

  public function testRoomIsReusedForFurtherNotifications(): void {
    $comment = $this->question('Frage');
    $recipient = User::create(['name' => 'wieder', 'mail' => 'w@example.invalid', 'status' => 1]);
    $recipient->save();
    $channel = $this->channel();
    $notification = $this->notificationFor($comment);
    self::$mock->append(new Response(200, [], json_encode(['room_id' => '!r:example.test'])), new Response(200, [], '{}'), new Response(200, [], '{}'));
    $this->assertSame('success', $channel->send($recipient, $notification, [], 1));
    $this->assertSame('success', $channel->send($recipient, $notification, [], 1));
    $this->assertCount(3, self::$history, 'createRoom nur einmal, danach zwei Sendungen.');
  }

  public function testOptInFormHookIsRegistered(): void {
    $this->assertTrue($this->container->get('module_handler')->hasImplementations('form_user_form_alter', ['dc_pf_matrix']));
  }

  public function testDeletingTheAccountRemovesOptInAndRoom(): void {
    $user = User::create(['name' => 'weg', 'mail' => 'w@example.invalid', 'status' => 1]);
    $user->save();
    $uid = (int) $user->id();
    $this->bot()->setEnabledFor($uid, TRUE);
    $data = $this->container->get('user.data');
    $data->set('dc_pf_matrix', $uid, MatrixBot::DATA_ROOM, '!r:example.test');
    $this->assertNotNull($data->get('dc_pf_matrix', $uid, MatrixBot::DATA_ROOM));

    $user->delete();

    $this->assertNull($data->get('dc_pf_matrix', $uid, MatrixBot::DATA_ROOM), 'Raum-ID verschwindet mit dem Konto (DSGVO).');
    $this->assertNull($data->get('dc_pf_matrix', $uid, MatrixBot::DATA_ENABLED));
  }

  /**
   * Fragesteller und Antwortende folgen dem Thread automatisch (Danse-Abo).
   */
  public function testAskerAndAnswererFollowTheThreadAutomatically(): void {
    $comment = $this->question('Frage');
    $node = $comment->getCommentedEntity();
    $asker = (int) $node->getOwnerId();
    $answerer = User::create(['name' => 'antwortender', 'mail' => 'a@example.invalid', 'status' => 1]);
    $answerer->save();
    Comment::create([
      'entity_type' => 'node', 'entity_id' => $node->id(), 'field_name' => 'comment', 'comment_type' => 'comment',
      'uid' => $answerer->id(), 'status' => 1, 'comment_body' => ['value' => 'x', 'format' => 'plain_text'],
    ])->save();
    $key = 'content-node-' . $node->id() . '-1-comment';
    $data = $this->container->get('user.data');
    $this->assertSame(1, (int) $data->get('danse', $asker, $key), 'Fragesteller folgt');
    $this->assertSame(1, (int) $data->get('danse', (int) $answerer->id(), $key), 'Antwortender folgt');
    $this->assertNull($data->get('danse', 0, $key), 'Anonyme folgen nie');
  }

  /**
   * Löschkonzept: Danse-Daten und erledigte Push-Jobs bleiben nicht unbegrenzt.
   */
  public function testRetentionIsConfigured(): void {
    $this->installConfig(['danse']);
    \Drupal\advancedqueue\Entity\Queue::create([
      'id' => 'push_framework', 'label' => 'Push Framework', 'backend' => 'database',
      'backend_configuration' => ['lease_time' => 300], 'processor' => 'cron', 'processing_time' => 90,
    ])->save();
    \Drupal::moduleHandler()->loadInclude('dc_pf_matrix', 'install');
    dc_pf_matrix_apply_retention();
    $prune = $this->config('danse.settings')->get('prune.content');
    $this->assertSame('days', $prune['type']);
    $this->assertSame(30, $prune['value']);
    $queue = \Drupal::entityTypeManager()->getStorage('advancedqueue_queue')->load('push_framework');
    $this->assertNotNull($queue, 'Queue des Push-Frameworks existiert.');
    $this->assertSame(['type' => 2, 'limit' => 7, 'state' => 'all'], $queue->getThreshold());
  }

}
