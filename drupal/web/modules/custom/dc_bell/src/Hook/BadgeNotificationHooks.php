<?php

declare(strict_types=1);

namespace Drupal\dc_bell\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\danse\Service as DanseService;
use Drupal\dc_bell\BadgePayload;
use Drupal\dc_bell\Plugin\Danse\DcBadge;
use Drupal\user\UserDataInterface;

/**
 * Wer ein Abzeichen bekommt (automatisch oder durch die Moderation), erhält eine Danse-Meldung (ADR-0058).
 */
final class BadgeNotificationHooks {

  public function __construct(
    private readonly DanseService $danse,
    private readonly UserDataInterface $userData,
    private readonly mixed $badges = NULL,
  ) {}

  #[Hook('dc_badge_awarded')]
  public function awarded(int $uid, string $badge, bool $manual): void {
    $plugin = $this->danse->getPluginInstance('dc_badge');
    if (!$plugin instanceof DcBadge) {
      return;
    }
    $label = (string) ($this->badges?->definitions()[$badge]['label'] ?? $badge);
    // Das Konto folgt seinen eigenen Abzeichen immer; die Meldung geht nur an dieses Konto.
    $this->userData->set('danse', $uid, BadgePayload::subscriptionKey($uid), 1);
    $plugin->createBadgeEvent($uid, $badge, $label, $manual);
  }

}
