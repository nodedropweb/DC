<?php

declare(strict_types=1);

namespace Drupal\dc_news;

use Drupal\Core\Url;

/**
 * Darstellung der eigenen Neuigkeiten.
 */
final class Articles {

  /**
   * @return array<int,array<string,mixed>>
   *   Renderliste; angeheftete Artikel zuerst, danach die neuesten.
   */
  public static function build(int $limit, bool $pager = FALSE): array {
    $storage = \Drupal::entityTypeManager()->getStorage('node');
    $query = $storage->getQuery()->accessCheck(TRUE)->condition('type', 'news')->condition('status', 1)
      ->sort('sticky', 'DESC')->sort('created', 'DESC');
    $pager ? $query->pager($limit) : $query->range(0, $limit);
    $formatter = \Drupal::service('date.formatter');
    $rows = [];
    foreach ($storage->loadMultiple($query->execute()) as $node) {
      $rows[] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['dc-news__article']],
        'title' => [
          '#type' => 'html_tag', '#tag' => 'h3',
          'link' => ['#type' => 'link', '#title' => $node->label(), '#url' => Url::fromRoute('entity.node.canonical', ['node' => $node->id()])],
        ],
        'date' => ['#type' => 'html_tag', '#tag' => 'p', '#attributes' => ['class' => ['dc-news__date']], '#plain_text' => $formatter->format($node->getCreatedTime(), 'custom', 'd.m.Y')],
        'body' => $node->get('field_news_body')->view(['label' => 'hidden', 'type' => 'text_trimmed', 'settings' => ['trim_length' => 300]]),
      ];
    }
    return $rows;
  }

}
