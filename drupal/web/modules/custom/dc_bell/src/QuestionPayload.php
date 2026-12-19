<?php

declare(strict_types=1);

namespace Drupal\dc_bell;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\danse\Entity\EventInterface;
use Drupal\danse\PayloadBase;
use Drupal\danse\PayloadInterface;
use Drupal\node\Entity\Node;
use Drupal\user\Entity\User;

/**
 * Danse-Nutzlast „Neue Frage“: Frage und die Kategorien, deren Abonnenten sie bekommen.
 */
final class QuestionPayload extends PayloadBase {

  /**
   * @param int[] $categoryIds
   */
  public function __construct(
    private readonly int $nid,
    private readonly array $categoryIds,
    private readonly string $title = '',
  ) {}

  public function label(EventInterface $event): string {
    return $this->title;
  }

  public function getEventReference(): string {
    return 'dcq-' . $this->nid;
  }

  /** Abonnenten: alle, die alle neuen Fragen wollen, und die der Kategorie (samt Oberkategorien) folgen. */
  public function getSubscriptionReferences(EventInterface $event): array {
    return array_merge([QuestionFollow::ALL], array_map([QuestionFollow::class, 'categoryKey'], $this->categoryIds));
  }

  public function prepareArray(): array {
    return ['nid' => $this->nid, 'categories' => $this->categoryIds, 'title' => $this->title];
  }

  public static function createFromArray(array $payload): ?PayloadInterface {
    return isset($payload['nid']) ? new self((int) $payload['nid'], array_map('intval', (array) ($payload['categories'] ?? [])), (string) ($payload['title'] ?? '')) : NULL;
  }

  public function getEntity(): ContentEntityInterface {
    return Node::load($this->nid);
  }

  /** Nur veröffentlichte Fragen, nur für Konten, die sie sehen dürfen, und nie für den Fragesteller selbst. */
  public function hasAccess(int $uid): bool {
    $node = Node::load($this->nid);
    $user = User::load($uid);
    return $node !== NULL && $user !== NULL && $node->isPublished() && (int) $node->getOwnerId() !== $uid && $node->access('view', $user);
  }

}
