<?php

declare(strict_types=1);

namespace Drupal\dc_messenger\Plugin\PushFrameworkChannel;

use Drupal\comment\CommentInterface;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\danse\Entity\NotificationInterface;
use Drupal\dc_messenger\PublicUrl;
use Drupal\dc_messenger\TelegramBot;
use Drupal\node\NodeInterface;
use Drupal\push_framework\Attribute\ChannelPlugin;
use Drupal\push_framework\ChannelBase;
use Drupal\user\UserInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Telegram-Kanal: nur Hinweis und Link, keine Titel, Namen oder Inhalte (Opt-in).
 */
#[ChannelPlugin(
  id: 'dc_telegram',
  label: new TranslatableMarkup('Telegram'),
  description: new TranslatableMarkup('Hinweis per Telegram.'),
)]
class DcTelegram extends ChannelBase {

  public const MAX_ATTEMPTS = 5;

  private TelegramBot $bot;

  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    $instance = parent::create($container, $configuration, $plugin_id, $plugin_definition);
    $instance->bot = $container->get('dc_messenger.telegram');
    return $instance;
  }

  public function getConfigName(): string {
    return 'dc_messenger.telegram';
  }

  public function applicable(UserInterface $user): bool {
    return $this->bot->configured() && $this->bot->chatId((int) $user->id()) !== '';
  }

  public function send(UserInterface $user, ContentEntityInterface $entity, array $content, int $attempt): string {
    $chat = $this->bot->chatId((int) $user->id());
    $status = $chat === '' ? 'gone' : $this->bot->send($chat, "Im Drupal Center gibt es Neues für dich:\n" . $this->link($entity));
    if ($status === 'ok') {
      return self::RESULT_STATUS_SUCCESS;
    }
    if ($status === 'gone') {
      $this->bot->unlink((int) $user->id());
      return self::RESULT_STATUS_FAILED;
    }
    return $attempt >= self::MAX_ATTEMPTS ? self::RESULT_STATUS_FAILED : self::RESULT_STATUS_RETRY;
  }

  private function link(ContentEntityInterface $entity): string {
    try {
      if ($entity instanceof NotificationInterface) {
        $entity = $entity->event()->getPayload()?->getEntity() ?? $entity;
      }
      if ($entity instanceof CommentInterface) {
        $entity = $entity->getCommentedEntity() ?? $entity;
      }
      if ($entity instanceof NodeInterface) {
        return PublicUrl::of($entity->toUrl('canonical'));
      }
      if ($entity instanceof UserInterface) {
        return PublicUrl::of(Url::fromRoute('dc_bell.all'));
      }
    }
    catch (\Throwable) {
      // Dann eben die Startseite; protokolliert wird davon nichts.
    }
    return PublicUrl::of(Url::fromRoute('<front>'));
  }

}
