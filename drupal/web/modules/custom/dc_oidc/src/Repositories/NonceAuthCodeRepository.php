<?php

declare(strict_types=1);

namespace Drupal\dc_oidc\Repositories;

use Drupal\dc_oidc\NonceStore;
use League\OAuth2\Server\Entities\AuthCodeEntityInterface;
use League\OAuth2\Server\Repositories\AuthCodeRepositoryInterface;

/**
 * Dekoriert das simple_oauth-Auth-Code-Repository und führt den nonce mit.
 */
final class NonceAuthCodeRepository implements AuthCodeRepositoryInterface {

  public function __construct(
    private readonly AuthCodeRepositoryInterface $inner,
    private readonly NonceStore $nonces,
  ) {}

  public function getNewAuthCode(): AuthCodeEntityInterface {
    return $this->inner->getNewAuthCode();
  }

  public function persistNewAuthCode(AuthCodeEntityInterface $authCodeEntity): void {
    $this->inner->persistNewAuthCode($authCodeEntity);
    $this->nonces->rememberForCode($authCodeEntity->getIdentifier());
  }

  public function revokeAuthCode($codeId): void {
    // Einlösung (Token-Request): nonce entnehmen, bevor der Code widerrufen wird.
    $this->nonces->redeem((string) $codeId);
    $this->inner->revokeAuthCode($codeId);
  }

  public function isAuthCodeRevoked($codeId): bool {
    return $this->inner->isAuthCodeRevoked($codeId);
  }

}
