<?php

declare(strict_types=1);

namespace Drupal\dc_tenders\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\dc_tenders\Tenders;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Die neuesten offenen Ausschreibungen für die rechte Spalte.
 */
#[Block(id: 'dc_tenders_open', admin_label: new TranslatableMarkup('Offene Ausschreibungen'), category: new TranslatableMarkup('Drupal Center'))]
final class OpenTendersBlock extends BlockBase implements ContainerFactoryPluginInterface {

  public const LIMIT = 5;

  /**
   * @param array<string,mixed> $configuration
   */
  public function __construct(array $configuration, string $plugin_id, mixed $plugin_definition, private readonly Tenders $tenders, private readonly AccountInterface $account) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * @param array<string,mixed> $configuration
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static($configuration, $plugin_id, $plugin_definition, $container->get('dc_tenders.tenders'), $container->get('current_user'));
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $build = [
      '#attributes' => ['class' => ['tenders-aside']],
      '#cache' => ['tags' => ['node_list:tender'], 'contexts' => ['user.permissions']],
      'items' => ['#type' => 'container', '#attributes' => ['class' => ['tenders-aside__items']]],
    ];
    $rows = $this->tenders->open(self::LIMIT);
    foreach ($rows as $i => $row) {
      $build['items'][$i] = ['#type' => 'component', '#component' => 'dc_theme:tender-card', '#props' => $row + ['compact' => TRUE]];
    }
    if (!$rows) {
      $build['items']['empty'] = ['#markup' => '<p class="tenders-aside__empty">' . $this->t('Gerade keine offene Ausschreibung.') . '</p>'];
    }
    $create = $this->account->hasPermission('create tender content')
      ? Url::fromRoute('node.add', ['node_type' => 'tender'])
      : Url::fromRoute('user.login', [], ['query' => ['destination' => '/node/add/tender']]);
    $build['actions'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['tenders-aside__actions']],
      'all' => ['#type' => 'link', '#title' => $this->t('Alle Ausschreibungen'), '#url' => Url::fromRoute('dc_tenders.list')],
      'create' => ['#type' => 'link', '#title' => $this->account->hasPermission('create tender content') ? $this->t('Ausschreibung einstellen') : $this->t('Anmelden und ausschreiben'), '#url' => $create, '#attributes' => ['class' => ['button']]],
    ];
    return $build;
  }

}
