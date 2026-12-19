<?php

declare(strict_types=1);

namespace Drupal\dc_community\Hook;

use Drupal\comment\CommentInterface;
use Drupal\comment\Entity\Comment;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\dc_community\AcceptedAnswer;
use Drupal\dc_community\Badge\BadgeEngine;
use Drupal\node\NodeInterface;
use Drupal\user\UserInterface;
use Drupal\votingapi\VoteInterface;

/**
 * Prüft nach Ereignissen, ob jemand ein Abzeichen verdient hat (ADR-0051).
 */
final class BadgeHooks {

  private const NODE_TYPES = ['question', 'event', 'tender', 'faq', 'guide'];

  public function __construct(private readonly BadgeEngine $engine) {}

  #[Hook('entity_insert')]
  public function inserted(EntityInterface $entity): void {
    $this->touch($entity, FALSE);
  }

  #[Hook('entity_update')]
  public function updated(EntityInterface $entity): void {
    $this->touch($entity, TRUE);
  }

  private function touch(EntityInterface $entity, bool $update): void {
    if (!$this->engine->isReady()) {
      return;
    }
    $uids = [];
    if ($entity instanceof CommentInterface) {
      $uids[] = (int) $entity->getOwnerId();
      $target = $entity->getCommentedEntity();
      if ($target instanceof NodeInterface) {
        $uids[] = (int) $target->getOwnerId();
      }
      if ($update) {
        $this->maybeEdited($entity);
      }
    }
    elseif ($entity instanceof NodeInterface && in_array($entity->bundle(), self::NODE_TYPES, TRUE)) {
      $uids[] = (int) $entity->getOwnerId();
      if ($update) {
        $this->maybeEdited($entity);
        if ($entity->hasField(AcceptedAnswer::FIELD) && $entity->get(AcceptedAnswer::FIELD)->target_id) {
          $accepted = Comment::load((int) $entity->get(AcceptedAnswer::FIELD)->target_id);
          $uids[] = $accepted ? (int) $accepted->getOwnerId() : 0;
        }
      }
    }
    elseif ($entity instanceof VoteInterface && $entity->getVotedEntityType() === 'comment') {
      $comment = Comment::load((int) $entity->getVotedEntityId());
      $uids[] = $comment ? (int) $comment->getOwnerId() : 0;
      $uids[] = (int) $entity->getOwnerId();
    }
    elseif ($entity instanceof UserInterface && $update) {
      $uids[] = (int) $entity->id();
    }
    foreach (array_unique(array_filter($uids)) as $uid) {
      $this->engine->evaluate($uid);
    }
  }

  /**
   * „Bearbeiter“: der Autor ändert den eigenen Beitrag mehr als fünf Minuten nach dem Schreiben.
   */
  private function maybeEdited(EntityInterface $entity): void {
    $owner = (int) $entity->getOwnerId();
    if ($owner <= 0 || (int) \Drupal::currentUser()->id() !== $owner) {
      return;
    }
    if ((int) $entity->getChangedTime() - (int) $entity->getCreatedTime() > 300) {
      $this->engine->award($owner, 'bearbeiter', FALSE);
    }
  }

  /**
   * Löschkonzept: Mit dem Konto verschwinden auch seine Abzeichen.
   */
  #[Hook('user_delete')]
  public function userDeleted(EntityInterface $account): void {
    $this->engine->deleteForUser((int) $account->id());
  }

  /**
   * Gleicht Konten nach und nach ab, damit zeitabhängige Abzeichen (zum Beispiel Jubiläum) ankommen.
   */
  #[Hook('cron')]
  public function cron(): void {
    if (!$this->engine->isReady()) {
      return;
    }
    $state = \Drupal::state();
    $uids = $this->engine->activeUidsAfter((int) $state->get('dc_community.badge_cursor', 0), 25);
    if (!$uids) {
      $state->set('dc_community.badge_cursor', 0);
      return;
    }
    foreach ($uids as $uid) {
      $this->engine->evaluate($uid);
    }
    $state->set('dc_community.badge_cursor', end($uids));
  }

}
