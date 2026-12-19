<?php

declare(strict_types=1);

namespace Drupal\dc_community;

use Drupal\comment\CommentInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\user\UserInterface;
use Drupal\votingapi\Entity\Vote;

/**
 * Up-/Downvotes auf Antworten über die Voting API.
 *
 * Datenschutz: Pro Nutzer wird genau ein Votum gespeichert (nötig gegen
 * Mehrfachabstimmung). Die Voting API würde zusätzlich einen Hash der
 * IP-Adresse ablegen; hier wird stattdessen ein konstanter Wert gesetzt.
 */
class VoteManager {

  public const VOTE_TYPE = 'dc_updown';
  public const SOURCE = 'dc';

  public function __construct(private readonly EntityTypeManagerInterface $entityTypeManager) {}

  /**
   * Gibt ein Votum ab (+1 / -1). Ein erneutes Votum ersetzt das alte.
   *
   * @throws \InvalidArgumentException
   *   Bei ungültigem Wert, anonymem Nutzer oder Selbstbewertung.
   */
  public function cast(CommentInterface $comment, UserInterface $voter, int $value): void {
    if ($value !== 1 && $value !== -1) {
      throw new \InvalidArgumentException('Ein Votum ist +1 oder -1.');
    }
    if ($voter->isAnonymous()) {
      throw new \InvalidArgumentException('Anonyme Nutzer dürfen nicht abstimmen.');
    }
    if ((int) $comment->getOwnerId() === (int) $voter->id()) {
      throw new \InvalidArgumentException('Eigene Beiträge dürfen nicht bewertet werden.');
    }
    $this->retract($comment, $voter);
    Vote::create([
      'type' => self::VOTE_TYPE,
      'entity_type' => 'comment',
      'entity_id' => $comment->id(),
      'value' => $value,
      'value_type' => 'points',
      'user_id' => $voter->id(),
      'vote_source' => self::SOURCE,
    ])->save();
    // Meldung an den Verfasser (dc_bell): Wert und neue Summe, ohne Angabe, wer abgestimmt hat.
    \Drupal::moduleHandler()->invokeAll('dc_answer_voted', [(int) $comment->getOwnerId(), (int) $comment->id(), $value, $this->total($comment)]);
  }

  /**
   * Nimmt das Votum eines Nutzers zurück.
   */
  public function retract(CommentInterface $comment, UserInterface $voter): void {
    $storage = $this->entityTypeManager->getStorage('vote');
    $ids = $storage->getQuery()->accessCheck(FALSE)
      ->condition('type', self::VOTE_TYPE)
      ->condition('entity_type', 'comment')
      ->condition('entity_id', $comment->id())
      ->condition('user_id', $voter->id())
      ->execute();
    if ($ids) {
      $storage->delete($storage->loadMultiple($ids));
    }
  }

  /**
   * Summe der Votes einer Antwort.
   */
  public function total(CommentInterface $comment): int {
    $storage = $this->entityTypeManager->getStorage('vote');
    $sum = 0;
    foreach ($storage->loadByProperties([
      'type' => self::VOTE_TYPE,
      'entity_type' => 'comment',
      'entity_id' => $comment->id(),
    ]) as $vote) {
      $sum += (int) $vote->getValue();
    }
    return $sum;
  }

  /**
   * Eigenes Votum eines Nutzers: +1, -1 oder 0.
   */
  public function current(CommentInterface $comment, int $uid): int {
    $votes = $this->entityTypeManager->getStorage('vote')->loadByProperties([
      'type' => self::VOTE_TYPE,
      'entity_type' => 'comment',
      'entity_id' => $comment->id(),
      'user_id' => $uid,
    ]);
    $vote = reset($votes);
    return $vote ? (int) $vote->getValue() : 0;
  }

}
