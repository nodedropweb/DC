<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_messenger\Kernel;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\Site\Settings;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Telegram verbinden und senden, Discord ankündigen; ohne Netz.
 */
#[Group('dc_messenger')]
#[RunTestsInSeparateProcesses]
final class MessengerKernelTest extends KernelTestBase {

  protected static $modules = [
    'system', 'user', 'field', 'text', 'filter', 'node', 'comment', 'advancedqueue',
    'push_framework', 'danse', 'dc_pf_matrix', 'dc_messenger',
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
    $this->installSchema('node', ['node_access']);
    $this->installSchema('user', ['users_data']);
    new Settings(Settings::getAll() + [
      'dc_telegram_bot_token' => 'testtoken',
      'dc_discord_webhook' => 'https://discord.com/api/webhooks/1/test',
      'dc_public_base_url' => 'https://dc.example',
    ]);
    $this->container->get('http_client');
    NodeType::create(['type' => 'news', 'name' => 'News'])->save();
    Role::create(['id' => 'anonymous', 'label' => 'Anonym'])->grantPermission('access content')->save();
    User::create(['name' => 'root', 'status' => 1])->save();
  }

  public function testTelegramLinkAndUnlink(): void {
    $bot = $this->container->get('dc_messenger.telegram');
    self::$mock->append(new Response(200, [], '{"ok":true,"result":{"username":"dc_test_bot"}}'));
    $url = $bot->linkUrl(1);
    $this->assertStringStartsWith('https://t.me/dc_test_bot?start=', $url);
    $code = substr($url, strpos($url, '=') + 1);
    $update = fn(int $id, string $type, string $text) => ['update_id' => $id, 'message' => ['chat' => ['id' => 42, 'type' => $type], 'text' => $text]];

    // In einer Gruppe wird nicht verbunden.
    self::$mock->append(new Response(200, [], json_encode(['ok' => TRUE, 'result' => [$update(1, 'group', "/start $code")]])));
    $bot->processUpdates();
    $this->assertSame('', $bot->chatId(1));

    self::$mock->append(new Response(200, [], json_encode(['ok' => TRUE, 'result' => [$update(2, 'private', "/start $code")]])), new Response(200, [], '{"ok":true}'));
    $bot->processUpdates();
    $this->assertSame('42', $bot->chatId(1));

    self::$mock->append(new Response(200, [], json_encode(['ok' => TRUE, 'result' => [$update(3, 'private', '/stop')]])));
    $bot->processUpdates();
    $this->assertSame('', $bot->chatId(1));
  }

  public function testTelegramSendsOnlyALinkAndForgetsBlockedChats(): void {
    $user = User::load(1);
    $this->container->get('user.data')->set('dc_messenger', 1, 'telegram_chat', '42');
    $channel = $this->container->get('push_framework.channel.plugin.manager')->createInstance('dc_telegram');
    $this->assertTrue($channel->applicable($user));
    $node = Node::create(['type' => 'news', 'title' => 'Geheimer Titel', 'status' => 1]);
    $node->save();

    self::$mock->append(new Response(200, [], '{"ok":true}'));
    $channel->send($user, $node, [], 1);
    $body = (string) end(self::$history)['request']->getBody();
    $this->assertStringContainsString('dc.example', $body);
    $this->assertStringNotContainsString('Geheimer', $body);

    self::$mock->append(new Response(403));
    $channel->send($user, $node, [], 1);
    $this->assertFalse($channel->applicable($user));
  }

  public function testDiscordAnnouncesOnlyPublishedContentWithoutMentions(): void {
    $queue = $this->container->get('queue')->get('dc_discord');
    $node = Node::create(['type' => 'news', 'title' => '@everyone [hier](https://boese.example)', 'status' => 0]);
    $node->save();
    $this->assertSame(0, $queue->numberOfItems());
    $node->setPublished()->save();
    $node->setTitle($node->label())->save();
    $this->assertSame(1, $queue->numberOfItems());

    self::$mock->append(new Response(204));
    $item = $queue->claimItem();
    $this->container->get('plugin.manager.queue_worker')->createInstance('dc_discord')->processItem($item->data);
    $sent = json_decode((string) end(self::$history)['request']->getBody(), TRUE);
    $this->assertSame([], $sent['allowed_mentions']['parse']);
    $this->assertStringContainsString('\@everyone', $sent['content']);
    $this->assertStringNotContainsString('[hier](', $sent['content']);
  }

}
