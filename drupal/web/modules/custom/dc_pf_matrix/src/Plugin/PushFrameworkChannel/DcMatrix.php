<?php

declare(strict_types=1);

namespace Drupal\dc_pf_matrix\Plugin\PushFrameworkChannel;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\dc_pf_matrix\MatrixBot;
use Drupal\push_framework\Attribute\ChannelPlugin;
use Drupal\push_framework\ChannelBase;
use Drupal\user\UserInterface;

/**
 * Matrix-Kanal: private Direktnachricht vom Bot @dcbot (Opt-in).
 */
#[ChannelPlugin(
  id: 'dc_matrix',
  label: new TranslatableMarkup('Matrix'),
  description: new TranslatableMarkup('Benachrichtigung per Matrix-Direktnachricht.'),
)]
class DcMatrix extends ChannelBase {

  /** Nach so vielen Fehlversuchen (z. B. noch kein Matrix-Konto) wird aufgegeben. */
  private const MAX_ATTEMPTS = 5;

  public function getConfigName(): string {
    return 'dc_pf_matrix.settings';
  }

  public function applicable(UserInterface $user): bool {
    return $this->bot()->isEnabledFor($user);
  }

  public function send(UserInterface $user, ContentEntityInterface $entity, array $content, int $attempt): string {
    $item = reset($content);
    if ($item === FALSE) {
      return self::RESULT_STATUS_FAILED;
    }
    $text = trim($item['subject'] . "\n" . $item['body']);
    $bot = $this->bot();
    $room = $bot->ensureRoom($user);
    if ($room !== NULL && $bot->sendText($room, $text, hash('sha256', $entity->getEntityTypeId() . ':' . $entity->id() . ':' . $user->id()))) {
      return self::RESULT_STATUS_SUCCESS;
    }
    return $attempt >= self::MAX_ATTEMPTS ? self::RESULT_STATUS_FAILED : self::RESULT_STATUS_RETRY;
  }

  private function bot(): MatrixBot {
    return \Drupal::service('dc_pf_matrix.bot');
  }

}
