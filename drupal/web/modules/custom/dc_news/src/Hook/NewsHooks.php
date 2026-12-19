<?php

declare(strict_types=1);

namespace Drupal\dc_news\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\State\StateInterface;
use Drupal\dc_news\Feeds;

/**
 * Stündlicher Feed-Abruf.
 */
final class NewsHooks {

  public function __construct(private readonly Feeds $feeds, private readonly StateInterface $state) {}

  #[Hook('cron')]
  public function cron(): void {
    $now = time();
    if ($now - (int) $this->state->get('dc_news.last', 0) < 3600) {
      return;
    }
    $this->state->set('dc_news.last', $now);
    $this->feeds->refresh();
  }

}
