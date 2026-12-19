<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_pf_matrix\Unit;

use Drupal\Core\Site\Settings;
use Drupal\dc_pf_matrix\MatrixBot;
use Drupal\Tests\UnitTestCase;
use Drupal\user\UserDataInterface;
use Drupal\user\UserInterface;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Psr\Log\LoggerInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;

#[Group('dc_pf_matrix')]
#[CoversClass(\Drupal\dc_pf_matrix\MatrixBot::class)]
final class MatrixBotTest extends UnitTestCase {

  private array $history = [];
  private array $data = [];
  private LoggerInterface $logger;

  protected function setUp(): void {
    parent::setUp();
    new Settings([
      'dc_matrix_api_url' => 'http://synapse:8008/',
      'dc_matrix_server_name' => 'example.test',
      'dc_matrix_as_token' => 'secret-as-token',
    ]);
    $this->logger = $this->createMock(LoggerInterface::class);
  }

  private function bot(array $responses): MatrixBot {
    $stack = HandlerStack::create(new MockHandler($responses));
    $stack->push(Middleware::history($this->history));
    $userData = $this->createMock(UserDataInterface::class);
    $userData->method('get')->willReturnCallback(fn($m, $uid, $k) => $this->data[$uid][$k] ?? NULL);
    $userData->method('set')->willReturnCallback(function ($m, $uid, $k, $v) { $this->data[$uid][$k] = $v; });
    return new MatrixBot(new Client(['handler' => $stack, 'http_errors' => TRUE]), $userData, $this->logger);
  }

  private function user(int $id): UserInterface {
    $user = $this->createMock(UserInterface::class);
    $user->method('id')->willReturn($id);
    return $user;
  }

  public function testOptInIsOffByDefaultAndToggles(): void {
    $bot = $this->bot([]);
    $user = $this->user(7);
    $this->assertFalse($bot->isEnabledFor($user), 'Privacy by Design: Standard ist aus.');
    $bot->setEnabledFor(7, TRUE);
    $this->assertTrue($bot->isEnabledFor($user));
    $bot->setEnabledFor(7, FALSE);
    $this->assertFalse($bot->isEnabledFor($user));
  }

  public function testIdsAreDerivedFromUidAndServerName(): void {
    $bot = $this->bot([]);
    $this->assertSame('@dcbot:example.test', $bot->botId());
    $this->assertSame('@u7:example.test', $bot->userId($this->user(7)));
  }

  public function testEnsureRoomCreatesPrivateDirectRoomOnceAndStoresOnlyRoomId(): void {
    $bot = $this->bot([new Response(200, [], json_encode(['room_id' => '!abc:example.test']))]);
    $user = $this->user(7);
    $this->assertSame('!abc:example.test', $bot->ensureRoom($user));
    // Zweiter Aufruf nutzt den gespeicherten Raum: keine weitere Anfrage (MockHandler wäre leer).
    $this->assertSame('!abc:example.test', $bot->ensureRoom($user));
    $this->assertCount(1, $this->history);

    $request = $this->history[0]['request'];
    $this->assertSame('POST', $request->getMethod());
    $this->assertSame('/_matrix/client/v3/createRoom', $request->getUri()->getPath());
    $this->assertSame('user_id=%40dcbot%3Aexample.test', $request->getUri()->getQuery());
    $this->assertSame('Bearer secret-as-token', $request->getHeaderLine('Authorization'));
    $body = json_decode((string) $request->getBody(), TRUE);
    $this->assertSame('trusted_private_chat', $body['preset']);
    $this->assertTrue($body['is_direct']);
    $this->assertSame(['@u7:example.test'], $body['invite']);
    $this->assertSame(['room_id' => '!abc:example.test'], $this->data[7], 'Nur die Raum-ID wird gespeichert.');
  }

  public function testEnsureRoomReturnsNullWhenUserHasNoMatrixAccount(): void {
    $bot = $this->bot([new Response(403, [], json_encode(['errcode' => 'M_FORBIDDEN']))]);
    $this->assertNull($bot->ensureRoom($this->user(9)));
    $this->assertArrayNotHasKey(9, $this->data);
  }

  public function testSendTextUsesIdempotentTransactionAndEncodesRoom(): void {
    $bot = $this->bot([new Response(200, [], json_encode(['event_id' => '$e']))]);
    $this->assertTrue($bot->sendText('!r/oom:example.test', 'Hallo', 'txn1'));
    $request = $this->history[0]['request'];
    $this->assertSame('PUT', $request->getMethod());
    $this->assertSame('/_matrix/client/v3/rooms/%21r%2Foom%3Aexample.test/send/m.room.message/txn1', $request->getUri()->getPath());
    $this->assertSame(['msgtype' => 'm.text', 'body' => 'Hallo'], json_decode((string) $request->getBody(), TRUE));
  }

  public function testFailuresNeverLogMessageContentOrRoomId(): void {
    $this->logger->expects($this->once())->method('warning')->with(
      $this->anything(),
      $this->callback(function (array $ctx) {
        $flat = json_encode($ctx);
        return !str_contains($flat, 'GEHEIMER TEXT') && !str_contains($flat, '!room:example.test');
      })
    );
    $bot = $this->bot([new Response(500)]);
    $this->assertFalse($bot->sendText('!room:example.test', 'GEHEIMER TEXT', 'txn'));
  }

  public function testUnconfiguredBotDoesNotCallTheNetwork(): void {
    new Settings(['dc_matrix_api_url' => '', 'dc_matrix_as_token' => '']);
    $this->logger->expects($this->once())->method('error');
    $bot = $this->bot([]);
    $this->assertFalse($bot->sendText('!r:x', 'x', 't'));
    $this->assertCount(0, $this->history);
  }

}
