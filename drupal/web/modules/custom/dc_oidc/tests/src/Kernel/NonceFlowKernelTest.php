<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_oidc\Kernel;

use Drupal\dc_oidc\NonceStore;
use Drupal\dc_oidc\OpenIdConnect\NonceIdTokenResponse;
use Drupal\dc_oidc\Repositories\NonceAuthCodeRepository;
use Drupal\KernelTests\KernelTestBase;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Signer\Rsa\Sha256;
use Lcobucci\JWT\Token\Parser;
use Lcobucci\JWT\Encoding\JoseEncoder;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\AuthCodeEntityInterface;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\UserEntityInterface;
use League\OAuth2\Server\Repositories\AuthCodeRepositoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Prüft den nonce-Fluss von dc_oidc gegen die echte simple_oauth-Verdrahtung.
 *
 */

#[Group('dc_oidc')]
#[RunTestsInSeparateProcesses]
final class NonceFlowKernelTest extends KernelTestBase {

  protected static $modules = ['system', 'user', 'file', 'serialization', 'consumers', 'simple_oauth', 'dc_oidc'];

  protected function setUp(): void {
    parent::setUp();
    // simple_oauth/IdTokenResponse leiten den Issuer aus dem Host ab.
    $_SERVER['HTTP_HOST'] = 'drupal.localhost';
  }

  private function push(string $method, array $query = []): void {
    $request = Request::create('/oauth/' . $method, $method === 'authorize' ? 'GET' : 'POST', $query);
    $request->setSession(new Session(new MockArraySessionStorage()));
    $this->container->get('request_stack')->push($request);
  }

  public function testSimpleOauthServicesAreWiredToDcOidc(): void {
    $this->assertInstanceOf(NonceIdTokenResponse::class, $this->container->get('simple_oauth.server.response_type'));
    $this->assertInstanceOf(NonceAuthCodeRepository::class, $this->container->get('simple_oauth.repositories.auth_code'));
  }

  public function testNonceSurvivesFromAuthorizeToTokenRequestExactlyOnce(): void {
    $store = $this->container->get('dc_oidc.nonce_store');
    $this->assertInstanceOf(NonceStore::class, $store);

    $inner = $this->createMock(AuthCodeRepositoryInterface::class);
    $repo = new NonceAuthCodeRepository($inner, $store);

    // Authorize-Request mit nonce.
    $this->push('authorize', ['nonce' => 'n-0S6_WzA2Mj']);
    $code = $this->createMock(AuthCodeEntityInterface::class);
    $code->method('getIdentifier')->willReturn('code-42');
    $inner->expects($this->once())->method('persistNewAuthCode')->with($code);
    $repo->persistNewAuthCode($code);

    // Token-Request: Code wird eingelöst (Widerruf), nonce wird entnommen.
    $inner->expects($this->once())->method('revokeAuthCode')->with('code-42');
    $repo->revokeAuthCode('code-42');
    $this->assertSame('n-0S6_WzA2Mj', $store->redeemed());

    // Zweite Einlösung desselben Codes liefert nichts mehr (Einmalverwendung).
    $store2 = new NonceStore($this->container->get('keyvalue.expirable'), $this->container->get('request_stack'));
    $store2->redeem('code-42');
    $this->assertNull($store2->redeemed());
  }

  public function testWithoutNonceNoClaimIsStored(): void {
    $store = $this->container->get('dc_oidc.nonce_store');
    $this->push('authorize');
    $store->rememberForCode('code-1');
    $store->redeem('code-1');
    $this->assertNull($store->redeemed());
  }

  public function testIdTokenCarriesTheRedeemedNonceAsSignedClaim(): void {
    $store = $this->container->get('dc_oidc.nonce_store');
    $this->push('authorize', ['nonce' => 'abc123']);
    $store->rememberForCode('code-7');
    $store->redeem('code-7');

    $response = $this->container->get('simple_oauth.server.response_type');
    $client = $this->createMock(ClientEntityInterface::class);
    $client->method('getIdentifier')->willReturn('synapse');
    $access = $this->createMock(AccessTokenEntityInterface::class);
    $access->method('getIdentifier')->willReturn('tok-1');
    $access->method('getClient')->willReturn($client);
    $access->method('getExpiryDateTime')->willReturn(new \DateTimeImmutable('+1 hour'));
    $user = $this->createMock(UserEntityInterface::class);
    $user->method('getIdentifier')->willReturn('1');

    $method = new \ReflectionMethod($response, 'getBuilder');
    $builder = $method->invoke($response, $access, $user);

    $pem = '';
    openssl_pkey_export(openssl_pkey_new(['private_key_bits' => 2048]), $pem);
    $jwt = $builder->getToken(new Sha256(), InMemory::plainText($pem))->toString();
    $claims = (new Parser(new JoseEncoder()))->parse($jwt)->claims();
    $this->assertSame('abc123', $claims->get('nonce'));
    $this->assertStringStartsWith('https://', (string) $claims->get('iss'), 'Issuer ist immer https://<Host>/ (ADR-0010).');
  }

  public function testIdTokenHasNoNonceClaimWhenNoneWasSent(): void {
    $response = $this->container->get('simple_oauth.server.response_type');
    $client = $this->createMock(ClientEntityInterface::class);
    $client->method('getIdentifier')->willReturn('synapse');
    $access = $this->createMock(AccessTokenEntityInterface::class);
    $access->method('getIdentifier')->willReturn('tok-2');
    $access->method('getClient')->willReturn($client);
    $access->method('getExpiryDateTime')->willReturn(new \DateTimeImmutable('+1 hour'));
    $user = $this->createMock(UserEntityInterface::class);
    $user->method('getIdentifier')->willReturn('1');
    $builder = (new \ReflectionMethod($response, 'getBuilder'))->invoke($response, $access, $user);
    $pem = '';
    openssl_pkey_export(openssl_pkey_new(['private_key_bits' => 2048]), $pem);
    $claims = (new Parser(new JoseEncoder()))->parse($builder->getToken(new Sha256(), InMemory::plainText($pem))->toString())->claims();
    $this->assertFalse($claims->has('nonce'));
  }

}
