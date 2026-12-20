<?php

declare(strict_types=1);

namespace Drupal\dc_messenger\Plugin\QueueWorker;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Queue\Attribute\QueueWorker;
use Drupal\Core\Queue\QueueWorkerBase;
use Drupal\Core\Session\AnonymousUserSession;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\dc_messenger\DiscordWebhook;
use Drupal\dc_messenger\PublicUrl;
use Drupal\node\NodeInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Kündigt neue Inhalte beim nächsten Cron-Lauf an.
 */
#[QueueWorker(
  id: 'dc_discord',
  title: new TranslatableMarkup('Discord-Ankündigungen'),
  cron: ['time' => 20],
)]
final class DiscordAnnounce extends QueueWorkerBase implements ContainerFactoryPluginInterface {

  private const LABELS = ['news' => 'Neuigkeit', 'question' => 'Neue Frage'];

  public function __construct(array $configuration, $plugin_id, $plugin_definition, private readonly EntityTypeManagerInterface $entityTypeManager, private readonly DiscordWebhook $discord) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new self($configuration, $plugin_id, $plugin_definition, $container->get('entity_type.manager'), $container->get('dc_messenger.discord'));
  }

  public function processItem($data): void {
    $node = $this->entityTypeManager->getStorage('node')->load((int) $data);
    // Inzwischen zurückgezogen, gelöscht oder nicht öffentlich: nichts senden.
    if (!$node instanceof NodeInterface || !isset(self::LABELS[$node->bundle()]) || !$node->isPublished() || !$node->access('view', new AnonymousUserSession())) {
      return;
    }
    if (!$this->discord->announce(self::LABELS[$node->bundle()], (string) $node->label(), PublicUrl::of($node->toUrl('canonical')))) {
      throw new \RuntimeException('Discord nicht erreichbar, nächster Versuch beim nächsten Cron-Lauf.');
    }
  }

}
