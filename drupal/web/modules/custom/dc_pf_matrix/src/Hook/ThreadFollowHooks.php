<?php

declare(strict_types=1);

namespace Drupal\dc_pf_matrix\Hook;

use Drupal\comment\CommentInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\user\UserDataInterface;

/**
 * Fragende und Antwortende folgen ihrem Thread automatisch.
 *
 * Danse benachrichtigt nur Nutzer, die eine Entität abonniert haben. Ohne
 * dieses Folgen würde der Fragesteller nie über neue Antworten informiert
 * (im Docker-Ende-zu-Ende-Test gefunden, ADR-0022). Das Abo ist nur ein
 * Flag in user.data und verschwindet mit dem Konto; ob und wohin zugestellt
 * wird, entscheidet allein das Matrix-Opt-in (standardmäßig aus).
 */
final class ThreadFollowHooks {

  public function __construct(private readonly UserDataInterface $userData) {}

  /** Danse-Abo-Schlüssel „neue Kommentare an dieser Entität“ (Plugin content). */
  public static function subscriptionKey(string $entityType, string|int $id): string {
    return implode('-', ['content', $entityType, $id, '1', 'comment']);
  }

  #[Hook('comment_insert')]
  public function commentInserted(EntityInterface $comment): void {
    if (!$comment instanceof CommentInterface) {
      return;
    }
    $entity = $comment->getCommentedEntity();
    if ($entity === NULL) {
      return;
    }
    $this->follow((int) $comment->getOwnerId(), $entity->getEntityTypeId(), $entity->id());
    if (method_exists($entity, 'getOwnerId')) {
      $this->follow((int) $entity->getOwnerId(), $entity->getEntityTypeId(), $entity->id());
    }
  }

  private function follow(int $uid, string $entityType, string|int $id): void {
    if ($uid > 0) {
      $this->userData->set('danse', $uid, self::subscriptionKey($entityType, $id), 1);
    }
  }

}
