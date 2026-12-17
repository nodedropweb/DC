<?php

declare(strict_types=1);

namespace Drupal\dc_oidc;

use Drupal\Core\KeyValueStore\KeyValueExpirableFactoryInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Hält den OIDC-nonce zwischen Authorize- und Token-Request.
 *
 * Der nonce wird beim Authorize-Request unter der Auth-Code-ID abgelegt (kurze
 * Lebensdauer, wie der Auth-Code selbst) und beim Einlösen genau einmal entnommen.
 */
final class NonceStore {

  public const COLLECTION = 'dc_oidc.nonce';
  public const TTL = 600;
  /** OIDC lässt beliebige Strings zu; wir begrenzen Länge und Zeichen defensiv. */
  private const PATTERN = '/^[\x21-\x7E]{1,255}$/';

  /** nonce des aktuell eingelösten Auth-Codes (nur für diesen Request). */
  private ?string $redeemed = NULL;

  public function __construct(
    private readonly KeyValueExpirableFactoryInterface $factory,
    private readonly RequestStack $requestStack,
  ) {}

  /** Merkt den nonce des laufenden Authorize-Requests zum Auth-Code. */
  public function rememberForCode(string $codeId): void {
    $request = $this->requestStack->getCurrentRequest();
    $nonce = $request?->query->get('nonce', $request->request->get('nonce'));
    if (is_string($nonce) && preg_match(self::PATTERN, $nonce) === 1) {
      $this->factory->get(self::COLLECTION)->setWithExpire($codeId, $nonce, self::TTL);
    }
  }

  /** Entnimmt den nonce zu einem eingelösten Auth-Code (einmalig). */
  public function redeem(string $codeId): void {
    $store = $this->factory->get(self::COLLECTION);
    $nonce = $store->get($codeId);
    if (is_string($nonce)) {
      $store->delete($codeId);
      $this->redeemed = $nonce;
    }
  }

  /** nonce für das ID-Token dieses Token-Requests, falls vorhanden. */
  public function redeemed(): ?string {
    return $this->redeemed;
  }

}
