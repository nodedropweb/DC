<?php

declare(strict_types=1);

namespace Drupal\dc_bell;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\danse\Entity\EventInterface;
use Drupal\danse\PayloadBase;
use Drupal\danse\PayloadInterface;
use Drupal\user\Entity\User;

/**
 * Danse-Nutzlast „Anerkennung“: Antwort wurde als Lösung angenommen oder hilfreich bewertet.
 *
 * Enthält nur Konto, Art, Antwort und Stufe; nie, wer angenommen oder bewertet hat.
 */
final class NotePayload extends PayloadBase {

  public const ACCEPTED = 'accepted';

  public const HELPFUL = 'helpful';

  public static function subscriptionKey(int $uid): string {
    return 'dcnote-' . $uid;
  }

  public function __construct(
    private readonly int $uid,
    private readonly string $kind,
    private readonly int $commentId,
    private readonly int $level = 0,
  ) {}

  public function label(EventInterface $event): string {
    return $this->kind === self::ACCEPTED ? 'Lösung angenommen' : 'Hilfreich bewertet';
  }

  public function getEventReference(): string {
    return 'dcnote-' . $this->uid . '-' . $this->kind . '-' . $this->commentId . '-' . $this->level;
  }

  public function getSubscriptionReferences(EventInterface $event): array {
    return [self::subscriptionKey($this->uid)];
  }

  public function prepareArray(): array {
    return ['uid' => $this->uid, 'kind' => $this->kind, 'cid' => $this->commentId, 'level' => $this->level];
  }

  public static function createFromArray(array $payload): ?PayloadInterface {
    return isset($payload['uid'], $payload['kind'], $payload['cid'])
      ? new self((int) $payload['uid'], (string) $payload['kind'], (int) $payload['cid'], (int) ($payload['level'] ?? 0))
      : NULL;
  }

  /** Nutzlast-Entität ist das Konto, das die Anerkennung bekommt. */
  public function getEntity(): ContentEntityInterface {
    return User::load($this->uid);
  }

  public function hasAccess(int $uid): bool {
    return $uid === $this->uid;
  }

}
