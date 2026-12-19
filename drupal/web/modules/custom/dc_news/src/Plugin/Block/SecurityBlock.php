<?php

declare(strict_types=1);

namespace Drupal\dc_news\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\dc_news\Feeds;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Die neuesten Sicherheitsmeldungen von drupal.org.
 */
#[Block(id: 'dc_news_security', admin_label: new TranslatableMarkup('Drupal-Sicherheit'), category: new TranslatableMarkup('Drupal Center'))]
final class SecurityBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * @param array<string,mixed> $configuration
   */
  public function __construct(array $configuration, string $plugin_id, mixed $plugin_definition, private readonly Feeds $feeds) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * @param array<string,mixed> $configuration
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static($configuration, $plugin_id, $plugin_definition, $container->get('dc_news.feeds'));
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $items = [];
    foreach ($this->feeds->security(5) as $s) {
      $items[] = [
        'kind' => ['#type' => 'html_tag', '#tag' => 'span', '#attributes' => ['class' => ['dc-news__kind']], '#plain_text' => $s['kind'] . ' · ' . date('d.m.', $s['date'])],
        'link' => ['#type' => 'link', '#title' => $s['title'], '#url' => Url::fromUri($s['link'])],
      ];
    }
    $build = ['#cache' => ['tags' => [Feeds::TAG]]];
    if ($items) {
      $build += [
        '#attributes' => ['class' => ['dc-news-security']],
        '#attached' => ['library' => ['dc_news/news']],
        'list' => ['#theme' => 'item_list', '#items' => $items],
      ];
    }
    return $build;
  }

}
