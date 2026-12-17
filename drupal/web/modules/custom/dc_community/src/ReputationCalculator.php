<?php

declare(strict_types=1);

namespace Drupal\dc_community;

/**
 * Reine Rechenregel für die Reputation (ohne Datenbankzugriff).
 */
final class ReputationCalculator {

  public const POINTS_PER_UPVOTE = 10;
  public const POINTS_PER_DOWNVOTE = -2;
  public const POINTS_PER_ACCEPTED = 15;

  /**
   * Berechnet die Reputation; sie ist nie negativ.
   */
  public function score(int $upvotes, int $downvotes, int $accepted): int {
    $score = $upvotes * self::POINTS_PER_UPVOTE
      + $downvotes * self::POINTS_PER_DOWNVOTE
      + $accepted * self::POINTS_PER_ACCEPTED;
    return max(0, $score);
  }

}
