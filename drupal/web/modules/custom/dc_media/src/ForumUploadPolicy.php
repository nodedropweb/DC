<?php

declare(strict_types=1);

namespace Drupal\dc_media;

use Drupal\Core\Session\AccountInterface;
use Drupal\dc_community\Badge\BadgeEngine;

/**
 * Wer im Forum Bilder hochladen darf (ADR-0082).
 *
 * Erlaubt ist es angemeldeten Mitgliedern mit dem Abzeichen „Mitglied“ (Reputation ab 50, ADR-0051) und allen mit dem Recht
 * „upload forum images“ (Moderation, Redaktionen). Wird das Abzeichen entzogen, endet das Recht sofort; eine eigene Rolle
 * gibt es dafür nicht.
 */
final class ForumUploadPolicy {

  /** Textformate, deren Bild-Upload an diese Regel gebunden ist. */
  public const EDITORS = ['forum_html'];

  public const BADGE = 'mitglied';

  public const PERMISSION = 'upload forum images';

  public function __construct(private readonly ?BadgeEngine $badges = NULL) {}

  public function appliesTo(string $editor): bool {
    return in_array($editor, self::EDITORS, TRUE);
  }

  public function allowed(AccountInterface $account): bool {
    if ($account->isAnonymous()) {
      return FALSE;
    }
    if ($account->hasPermission(self::PERMISSION)) {
      return TRUE;
    }
    return $this->badges !== NULL && $this->badges->isReady() && isset($this->badges->awardedMap((int) $account->id())[self::BADGE]);
  }

}
