<?php

declare(strict_types=1);

namespace Drupal\dc_news\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Datetime\DateFormatterInterface;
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
  public function __construct(array $configuration, string $plugin_id, mixed $plugin_definition, private readonly Feeds $feeds, private readonly DateFormatterInterface $dates) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * @param array<string,mixed> $configuration
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static($configuration, $plugin_id, $plugin_definition, $container->get('dc_news.feeds'), $container->get('date.formatter'));
  }

  /**
   * {@inheritdoc}
   *
   * Gleiche Karte wie bei den Veranstaltungen (Datumskachel, Titel, Schild).
   */
  public function build(): array {
    $build = ['#cache' => ['tags' => [Feeds::TAG]]];
    $rows = $this->feeds->security(3);
    if (!$rows) {
      return $build;
    }
    $build += [
      '#attributes' => ['class' => ['events-aside']],
      '#attached' => ['library' => ['dc_news/news']],
      'items' => ['#type' => 'container'],
    ];
    foreach ($rows as $i => $s) {
      $parts = Feeds::splitAdvisory($s['title']);
      $build['items'][$i] = [
        '#type' => 'component', '#component' => 'dc_theme:event-card',
        '#props' => [
          'day' => $this->dates->format($s['date'], 'custom', 'd'),
          'month' => $this->dates->format($s['date'], 'custom', 'M'),
          'url' => $s['link'],
          'title' => $parts['title'],
          'when' => $parts['detail'],
          'format' => $s['kind'],
          'compact' => TRUE,
        ],
      ];
    }
    $build['actions'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['events-aside__actions']],
      'all' => ['#type' => 'link', '#title' => $this->t('Alle Sicherheitsmeldungen'), '#url' => Url::fromUri('https://www.drupal.org/security')],
    ];
    return $build;
  }

}
