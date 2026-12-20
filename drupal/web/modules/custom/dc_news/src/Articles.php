<?php

declare(strict_types=1);

namespace Drupal\dc_news;

use Drupal\Component\Utility\Unicode;
use Drupal\Core\Url;
use Drupal\node\NodeInterface;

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
        'body' => ['#type' => 'html_tag', '#tag' => 'p', 'intro' => ['#plain_text' => self::intro($node)]],
      ];
    }
    return $rows;
  }

  /**
   * Der erste Absatz als reiner Text; Zwischenüberschriften und Bilder gehören nicht in den Anreißer.
   */
  public static function intro(NodeInterface $node): string {
    $html = (string) $node->get('field_news_body')->processed;
    $first = preg_match('~<p[^>]*>(.*?)</p>~su', $html, $match) ? $match[1] : $html;
    $text = trim(html_entity_decode(strip_tags($first), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    return Unicode::truncate($text, 300, TRUE, TRUE);
  }

}
