<?php

declare(strict_types=1);

namespace Drupal\dc_oidc\OpenIdConnect;

use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\dc_oidc\NonceStore;
use Drupal\simple_oauth\OpenIdConnect\OpenIdConnectIdTokenResponse;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\UserEntityInterface;
use OpenIDConnectServer\ClaimExtractor;
use OpenIDConnectServer\Repositories\IdentityProviderInterface;

/**
 * ID-Token-Antwort, die den nonce der Authentifizierungsanfrage zurückgibt.
 */
final class NonceIdTokenResponse extends OpenIdConnectIdTokenResponse {

  public function __construct(
    IdentityProviderInterface $identityProvider,
    ClaimExtractor $claimExtractor,
    LanguageManagerInterface $languageManager,
    ?string $keyIdentifier,
    private readonly NonceStore $nonces,
  ) {
    parent::__construct($identityProvider, $claimExtractor, $languageManager, $keyIdentifier);
  }

  protected function getBuilder(AccessTokenEntityInterface $accessToken, UserEntityInterface $userEntity) {
    $builder = parent::getBuilder($accessToken, $userEntity);
    $nonce = $this->nonces->redeemed();
    return $nonce === NULL ? $builder : $builder->withClaim('nonce', $nonce);
  }

}
