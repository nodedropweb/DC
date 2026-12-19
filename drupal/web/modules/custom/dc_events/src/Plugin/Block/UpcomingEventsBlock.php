<?php

declare(strict_types=1);

namespace Drupal\dc_events\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\dc_events\Events;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Die nächsten Veranstaltungen für die rechte Spalte.
 */
#[Block(id: 'dc_events_upcoming', admin_label: new TranslatableMarkup('Nächste Veranstaltungen'), category: new TranslatableMarkup('Drupal Center'))]
final class UpcomingEventsBlock extends BlockBase implements ContainerFactoryPluginInterface {

  public const LIMIT = 3;

  /**
   * @param array<string,mixed> $configuration
   */
  public function __construct(array $configuration, string $plugin_id, mixed $plugin_definition, private readonly Events $events, private readonly AccountInterface $account) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * @param array<string,mixed> $configuration
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static($configuration, $plugin_id, $plugin_definition, $container->get('dc_events.events'), $container->get('current_user'));
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $build = [
      '#attributes' => ['class' => ['events-aside']],
      '#cache' => ['tags' => ['node_list:event'], 'contexts' => ['user.permissions'], 'max-age' => 900],
      'items' => ['#type' => 'container', '#attributes' => ['class' => ['events-aside__items']]],
    ];
    $rows = $this->events->list(TRUE, self::LIMIT);
    foreach ($rows as $i => $row) {
      $build['items'][$i] = ['#type' => 'component', '#component' => 'dc_theme:event-card', '#props' => $row + ['compact' => TRUE]];
    }
    if (!$rows) {
      $build['items']['empty'] = ['#markup' => '<p class="events-aside__empty">' . $this->t('Gerade nichts geplant.') . '</p>'];
    }
    $can = $this->account->hasPermission('create event content');
    $build['actions'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['events-aside__actions']],
      'all' => ['#type' => 'link', '#title' => $this->t('Alle Veranstaltungen'), '#url' => Url::fromRoute('dc_events.list')],
      'create' => [
        '#type' => 'link',
        '#title' => $can ? $this->t('Veranstaltung eintragen') : $this->t('Anmelden und eintragen'),
        '#url' => $can ? Url::fromRoute('node.add', ['node_type' => 'event']) : Url::fromRoute('user.login', [], ['query' => ['destination' => '/node/add/event']]),
        '#attributes' => ['class' => ['button']],
      ],
    ];
    return $build;
  }

}
