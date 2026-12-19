<?php

declare(strict_types=1);

namespace Drupal\dc_news\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\dc_news\Articles;
use Drupal\dc_news\Feeds;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Aktuelle Versionen und Neuigkeiten, oben auf der Startseite.
 */
#[Block(id: 'dc_news_top', admin_label: new TranslatableMarkup('Versionen und Neuigkeiten'), category: new TranslatableMarkup('Drupal Center'))]
final class NewsTopBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * @param array<string,mixed> $configuration
   */
  public function __construct(array $configuration, string $plugin_id, mixed $plugin_definition, private readonly Feeds $feeds, private readonly AccountInterface $account) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * @param array<string,mixed> $configuration
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static($configuration, $plugin_id, $plugin_definition, $container->get('dc_news.feeds'), $container->get('current_user'));
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $build = [
      '#attributes' => ['class' => ['dc-news']],
      '#attached' => ['library' => ['dc_news/news']],
      '#cache' => ['tags' => [Feeds::TAG, 'node_list:news'], 'contexts' => ['user.permissions']],
    ];
    if ($versions = $this->feeds->versions()) {
      $items = [];
      foreach ($versions as $v) {
        $items[] = [
          '#type' => 'link',
          '#title' => $this->t('Drupal @v (@d)', ['@v' => $v['version'], '@d' => date('d.m.Y', $v['date'])]),
          '#url' => Url::fromUri($v['link']),
        ];
      }
      $build['versions'] = ['#theme' => 'item_list', '#items' => $items, '#title' => $this->t('Aktuelle Versionen'), '#attributes' => ['class' => ['dc-news__versions']]];
    }
    $build['articles'] = Articles::build(3);
    $build['more'] = ['#type' => 'link', '#title' => $this->t('Alle Neuigkeiten'), '#url' => Url::fromRoute('dc_news.list'), '#attributes' => ['class' => ['dc-news__more']]];
    if ($this->account->hasPermission('create news content')) {
      $build['write'] = ['#type' => 'link', '#title' => $this->t('Artikel schreiben'), '#url' => Url::fromRoute('node.add', ['node_type' => 'news']), '#attributes' => ['class' => ['button', 'dc-news__write']]];
    }
    return $build;
  }

}
