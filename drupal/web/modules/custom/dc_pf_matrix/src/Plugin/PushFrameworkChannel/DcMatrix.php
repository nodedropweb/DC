<?php

declare(strict_types=1);

namespace Drupal\dc_pf_matrix\Plugin\PushFrameworkChannel;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\dc_pf_matrix\MatrixBot;
use Drupal\dc_pf_matrix\NotificationSummarizer;
use Drupal\push_framework\Attribute\ChannelPlugin;
use Drupal\push_framework\ChannelBase;
use Drupal\user\UserInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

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
  public const MAX_ATTEMPTS = 5;

  private MatrixBot $bot;

  private NotificationSummarizer $summarizer;

  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    $instance = parent::create($container, $configuration, $plugin_id, $plugin_definition);
    $instance->bot = $container->get('dc_pf_matrix.bot');
    $instance->summarizer = $container->get('dc_pf_matrix.summarizer');
    return $instance;
  }

  public function getConfigName(): string {
    return 'dc_pf_matrix.settings';
  }

  public function applicable(UserInterface $user): bool {
    return $this->bot->isEnabledFor($user);
  }

  /**
   * {@inheritdoc}
   *
   * Der vom Push Framework gerenderte Inhalt ($content) wird bewusst ignoriert:
   * gesendet wird nur der kurze Text aus dem NotificationSummarizer.
   */
  public function send(UserInterface $user, ContentEntityInterface $entity, array $content, int $attempt): string {
    $room = $this->bot->ensureRoom($user);
    $txn = hash('sha256', $entity->getEntityTypeId() . ':' . $entity->id() . ':' . $user->id());
    if ($room !== NULL && $this->bot->sendText($room, $this->summarizer->describe($entity), $txn)) {
      return self::RESULT_STATUS_SUCCESS;
    }
    return $attempt >= self::MAX_ATTEMPTS ? self::RESULT_STATUS_FAILED : self::RESULT_STATUS_RETRY;
  }

}
