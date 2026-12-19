<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_oidc\Unit;

use Drupal\Core\KeyValueStore\KeyValueExpirableFactoryInterface;
use Drupal\Core\KeyValueStore\KeyValueStoreExpirableInterface;
use Drupal\dc_oidc\NonceStore;
use Drupal\Tests\UnitTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use PHPUnit\Framework\Attributes\Group;

#[Group('dc_oidc')]
final class NonceStoreTest extends UnitTestCase {

  private function store(Request $request, array &$data): NonceStore {
    $kv = $this->createMock(KeyValueStoreExpirableInterface::class);
    $kv->method('setWithExpire')->willReturnCallback(function ($k, $v) use (&$data) { $data[$k] = $v; });
    $kv->method('get')->willReturnCallback(function ($k) use (&$data) { return $data[$k] ?? NULL; });
    $kv->method('delete')->willReturnCallback(function ($k) use (&$data) { unset($data[$k]); });
    $factory = $this->createMock(KeyValueExpirableFactoryInterface::class);
    $factory->method('get')->willReturn($kv);
    $stack = new RequestStack();
    $stack->push($request);
    return new NonceStore($factory, $stack);
  }

  public function testNonceRoundTripIsSingleUse(): void {
    $data = [];
    $this->store(Request::create('/oauth/authorize', 'GET', ['nonce' => 'abc-123_X']), $data)->rememberForCode('code1');
    $this->assertSame(['code1' => 'abc-123_X'], $data);

    $redeem = $this->store(Request::create('/oauth/token', 'POST'), $data);
    $redeem->redeem('code1');
    $this->assertSame('abc-123_X', $redeem->redeemed());
    $this->assertSame([], $data, 'nonce wird nur einmal ausgegeben');
  }

  public function testInvalidOrMissingNonceIsIgnored(): void {
    $data = [];
    $this->store(Request::create('/oauth/authorize', 'GET'), $data)->rememberForCode('c');
    $this->store(Request::create('/oauth/authorize', 'GET', ['nonce' => "bad nonce\n"]), $data)->rememberForCode('c');
    $this->store(Request::create('/oauth/authorize', 'GET', ['nonce' => str_repeat('a', 256)]), $data)->rememberForCode('c');
    $this->assertSame([], $data);
    $s = $this->store(Request::create('/oauth/token', 'POST'), $data);
    $s->redeem('unknown');
    $this->assertNull($s->redeemed());
  }

}
