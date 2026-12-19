<?php

declare(strict_types=1);

namespace Drupal\dc_bell\Plugin\Danse;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\danse\Attribute\Danse;
use Drupal\danse\Entity\EventInterface;
use Drupal\danse\PayloadInterface;
use Drupal\danse\PluginBase;
use Drupal\dc_bell\BadgePayload;

/**
 * Danse-Ereignisse für Abzeichen (automatisch erreicht oder von der Moderation verliehen).
 */
#[Danse(
  id: 'dc_badge',
  label: new TranslatableMarkup('Abzeichen'),
  description: new TranslatableMarkup('Meldet einem Mitglied ein neues Abzeichen.'),
)]
class DcBadge extends PluginBase {

  public const TOPIC = 'awarded';

  public function assertPayload(PayloadInterface $payload): bool {
    return $payload instanceof BadgePayload;
  }

  public function createBadgeEvent(int $uid, string $badge, string $label, bool $manual = FALSE): ?EventInterface {
    return $this->createEvent(self::TOPIC, $label, new BadgePayload($uid, $badge, $label, $manual));
  }

}
