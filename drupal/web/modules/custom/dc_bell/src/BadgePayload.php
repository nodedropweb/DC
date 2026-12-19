<?php

declare(strict_types=1);

namespace Drupal\dc_bell;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\danse\Entity\EventInterface;
use Drupal\danse\PayloadBase;
use Drupal\danse\PayloadInterface;
use Drupal\user\Entity\User;

/**
 * Danse-Nutzlast „Abzeichen erhalten“: nur Konto-ID, Abzeichen-Schlüssel und Bezeichnung.
 */
final class BadgePayload extends PayloadBase {

  /** Abo-Schlüssel je Konto; wird bei der Vergabe gesetzt, das Konto bekommt nur eigene Meldungen. */
  public static function subscriptionKey(int $uid): string {
    return 'dcbadge-' . $uid;
  }

  public function __construct(
    private readonly int $uid,
    private readonly string $badge,
    private readonly string $badgeLabel,
    private readonly bool $manual = FALSE,
  ) {}

  public function label(EventInterface $event): string {
    return $this->badgeLabel;
  }

  public function getEventReference(): string {
    return 'dcbadge-' . $this->uid . '-' . $this->badge . ($this->manual ? '-m' : '');
  }

  public function getSubscriptionReferences(EventInterface $event): array {
    return [self::subscriptionKey($this->uid)];
  }

  public function prepareArray(): array {
    return ['uid' => $this->uid, 'badge' => $this->badge, 'label' => $this->badgeLabel, 'manual' => $this->manual];
  }

  public static function createFromArray(array $payload): ?PayloadInterface {
    return isset($payload['uid'], $payload['badge']) ? new self((int) $payload['uid'], (string) $payload['badge'], (string) ($payload['label'] ?? ''), !empty($payload['manual'])) : NULL;
  }

  /** Die Nutzlast-Entität ist das Konto, das das Abzeichen bekommt. */
  public function getEntity(): ContentEntityInterface {
    return User::load($this->uid);
  }

  public function hasAccess(int $uid): bool {
    return $uid === $this->uid;
  }

}
