<?php

declare(strict_types=1);

namespace Drupal\dc_community;

use Drupal\comment\CommentInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\node\NodeInterface;
use Drupal\user\UserInterface;

/**
 * Lösung, „gelöst“-Status und „hilfreich“-Markierung (ADR-0049).
 *
 * - Akzeptierte Antwort je Frage (Node-Basisfeld `dc_accepted_comment`).
 * - „Gelöst“ ohne Antwort (Node-Basisfeld `dc_solved`), wenn die Frage sich anders erledigt hat.
 * - „Hilfreich“ (Kommentar-Basisfeld `dc_helpful`): Hervorhebung durch Fragesteller oder Moderation.
 * Es wird nie gespeichert, wer markiert hat, nur der Zustand.
 */
class AcceptedAnswer {

  public const FIELD = 'dc_accepted_comment';
  public const SOLVED_FIELD = 'dc_solved';
  public const HELPFUL_FIELD = 'dc_helpful';
  public const PERM_MODERATE = 'mark any answer as solution';
  public const PERM_HELPFUL = 'mark answers as helpful';

  public function __construct(private readonly EntityTypeManagerInterface $entityTypeManager) {}

  public static function solvedFieldDefinition(): BaseFieldDefinition {
    return BaseFieldDefinition::create('boolean')
      ->setLabel(t('Als gelöst markiert'))
      ->setDefaultValue(FALSE)
      ->setTranslatable(FALSE);
  }

  public static function helpfulFieldDefinition(): BaseFieldDefinition {
    return BaseFieldDefinition::create('boolean')
      ->setLabel(t('Als hilfreich markiert'))
      ->setDefaultValue(FALSE)
      ->setTranslatable(FALSE);
  }

  /**
   * Fragesteller oder Moderation dürfen über Lösung und Status entscheiden.
   */
  public function mayDecide(NodeInterface $question, UserInterface $actor): bool {
    if ($actor->isAnonymous()) {
      return FALSE;
    }
    return (int) $question->getOwnerId() === (int) $actor->id() || $actor->hasPermission(self::PERM_MODERATE);
  }

  /**
   * Markiert eine Antwort als akzeptiert (Fragesteller oder Moderation).
   *
   * @throws \InvalidArgumentException
   */
  public function accept(NodeInterface $question, CommentInterface $answer, UserInterface $actor): void {
    if (!$this->mayDecide($question, $actor)) {
      throw new \InvalidArgumentException('Nur der Fragesteller oder die Moderation darf eine Antwort akzeptieren.');
    }
    if ((int) $answer->getCommentedEntityId() !== (int) $question->id() || $answer->getCommentedEntityTypeId() !== 'node') {
      throw new \InvalidArgumentException('Die Antwort gehört nicht zu dieser Frage.');
    }
    $before = $this->get($question);
    $question->set(self::FIELD, $answer->id())->save();
    if ($before !== (int) $answer->id()) {
      // Meldung an den Verfasser der Antwort (dc_bell); nicht, wenn er sie selbst angenommen hat.
      \Drupal::moduleHandler()->invokeAll('dc_answer_accepted', [(int) $answer->getOwnerId(), (int) $answer->id(), (int) $actor->id()]);
    }
  }

  /**
   * Hebt die Akzeptierung auf (Fragesteller oder Moderation).
   */
  public function unaccept(NodeInterface $question, UserInterface $actor): void {
    if (!$this->mayDecide($question, $actor)) {
      throw new \InvalidArgumentException('Nur der Fragesteller oder die Moderation darf die Akzeptierung aufheben.');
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

  /**
   * Von Hand als gelöst markiert (ohne akzeptierte Antwort).
   */
  public function isManuallySolved(NodeInterface $question): bool {
    return $question->hasField(self::SOLVED_FIELD) && (bool) $question->get(self::SOLVED_FIELD)->value;
  }

  /**
   * Gelöst: akzeptierte Antwort oder von Hand markiert.
   */
  public function isSolved(NodeInterface $question): bool {
    return $this->get($question) !== NULL || $this->isManuallySolved($question);
  }

  /**
   * Setzt oder löscht „gelöst“ ohne Antwort (Fragesteller oder Moderation).
   *
   * @throws \InvalidArgumentException
   */
  public function setSolved(NodeInterface $question, bool $solved, UserInterface $actor): void {
    if (!$this->mayDecide($question, $actor)) {
      throw new \InvalidArgumentException('Nur der Fragesteller oder die Moderation darf den Status ändern.');
    }
    $question->set(self::SOLVED_FIELD, $solved ? 1 : 0)->save();
  }

  public function isHelpful(CommentInterface $answer): bool {
    return $answer->hasField(self::HELPFUL_FIELD) && (bool) $answer->get(self::HELPFUL_FIELD)->value;
  }

  /**
   * Darf der Nutzer diese Antwort als hilfreich markieren?
   *
   * Nie die eigene Antwort. Erlaubt sind der Fragesteller (mit dem Recht zum
   * Akzeptieren) und die Moderation.
   */
  public function mayMarkHelpful(CommentInterface $answer, UserInterface $actor): bool {
    $question = $answer->getCommentedEntity();
    if ($actor->isAnonymous() || !$question || $answer->getCommentedEntityTypeId() !== 'node' || (int) $answer->getOwnerId() === (int) $actor->id()) {
      return FALSE;
    }
    $asker = (int) $question->getOwnerId() === (int) $actor->id() && $actor->hasPermission('accept answers');
    return $asker || $actor->hasPermission(self::PERM_HELPFUL);
  }

  /**
   * Setzt oder löscht „hilfreich“.
   *
   * @throws \InvalidArgumentException
   */
  public function setHelpful(CommentInterface $answer, bool $helpful, UserInterface $actor): void {
    if (!$this->mayMarkHelpful($answer, $actor)) {
      throw new \InvalidArgumentException('Sie dürfen diese Antwort nicht als hilfreich markieren.');
    }
    $answer->set(self::HELPFUL_FIELD, $helpful ? 1 : 0)->save();
  }

}
