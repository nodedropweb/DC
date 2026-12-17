<?php

declare(strict_types=1);

namespace Drupal\dc_community;

use Drupal\comment\CommentInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\node\NodeInterface;
use Drupal\user\UserInterface;

/**
 * Akzeptierte Antwort je Frage (Node-Basisfeld `dc_accepted_comment`).
 */
class AcceptedAnswer {

  public const FIELD = 'dc_accepted_comment';

  public function __construct(private readonly EntityTypeManagerInterface $entityTypeManager) {}

  /**
   * Der Fragesteller markiert eine Antwort als akzeptiert.
   *
   * @throws \InvalidArgumentException
   */
  public function accept(NodeInterface $question, CommentInterface $answer, UserInterface $actor): void {
    if ((int) $question->getOwnerId() !== (int) $actor->id() || $actor->isAnonymous()) {
      throw new \InvalidArgumentException('Nur der Fragesteller darf eine Antwort akzeptieren.');
    }
    if ((int) $answer->getCommentedEntityId() !== (int) $question->id() || $answer->getCommentedEntityTypeId() !== 'node') {
      throw new \InvalidArgumentException('Die Antwort gehört nicht zu dieser Frage.');
    }
    $question->set(self::FIELD, $answer->id())->save();
  }

  /**
   * Hebt die Akzeptierung auf.
   */
  public function unaccept(NodeInterface $question, UserInterface $actor): void {
    if ((int) $question->getOwnerId() !== (int) $actor->id() || $actor->isAnonymous()) {
      throw new \InvalidArgumentException('Nur der Fragesteller darf die Akzeptierung aufheben.');
    }
    $question->set(self::FIELD, NULL)->save();
  }

  /**
   * ID der akzeptierten Antwort oder NULL.
   */
  public function get(NodeInterface $question): ?int {
    $value = $question->get(self::FIELD)->target_id;
    return $value === NULL ? NULL : (int) $value;
  }

}
