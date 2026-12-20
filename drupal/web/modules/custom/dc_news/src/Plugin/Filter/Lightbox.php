<?php

declare(strict_types=1);

namespace Drupal\dc_news\Plugin\Filter;

use Drupal\Component\Utility\Html;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\filter\Attribute\Filter;
use Drupal\filter\FilterProcessResult;
use Drupal\filter\Plugin\FilterBase;
use Drupal\filter\Plugin\FilterInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Öffnet Bilder in Neuigkeiten beim Anklicken groß in der Lightbox (Colorbox, ADR-0080).
 *
 * Läuft als letzter Filter, nach HTML-Prüfung und Bildunterschrift. Nur eigene Bilder (Adresse beginnt mit "/")
 * bekommen den Link. Ist Colorbox nicht eingeschaltet, bleibt der Text unverändert.
 */
#[Filter(
  id: 'dc_news_lightbox',
  title: new TranslatableMarkup('Bilder in der Lightbox öffnen (Colorbox)'),
  type: FilterInterface::TYPE_TRANSFORM_IRREVERSIBLE,
  weight: 20,
)]
final class Lightbox extends FilterBase implements ContainerFactoryPluginInterface {

  public function __construct(array $configuration, $plugin_id, $plugin_definition, private readonly ?object $attachment = NULL) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): self {
    return new self($configuration, $plugin_id, $plugin_definition, $container->has('colorbox.attachment') ? $container->get('colorbox.attachment') : NULL);
  }

  public function process($text, $langcode): FilterProcessResult {
    if ($this->attachment === NULL || stripos((string) $text, '<img') === FALSE) {
      return new FilterProcessResult((string) $text);
    }
    $dom = Html::load((string) $text);
    $images = [];
    foreach ($dom->getElementsByTagName('img') as $img) {
      $images[] = $img;
    }
    $found = FALSE;
    foreach ($images as $img) {
      $src = $img->getAttribute('src');
      if (!str_starts_with($src, '/') || str_starts_with($src, '//') || $img->parentNode?->nodeName === 'a') {
        continue;
      }
      $title = $img->getAttribute('alt');
      $figure = $img->parentNode;
      if ($figure && $figure->nodeName === 'figure') {
        foreach ($figure->getElementsByTagName('figcaption') as $caption) {
          $title = trim($caption->textContent) ?: $title;
        }
      }
      $link = $dom->createElement('a');
      $link->setAttribute('href', $src);
      $link->setAttribute('class', 'colorbox');
      $link->setAttribute('data-colorbox-gallery', 'news');
      $link->setAttribute('title', $title);
      $img->parentNode->replaceChild($link, $img);
      $link->appendChild($img);
      $found = TRUE;
    }
    $result = new FilterProcessResult($found ? Html::serialize($dom) : (string) $text);
    if ($found) {
      $build = [];
      $this->attachment->attach($build);
      $result->setAttachments($build['#attached'] ?? []);
    }
    return $result;
  }

  public function tips($long = FALSE): string {
    return (string) new TranslatableMarkup('Bilder lassen sich anklicken und öffnen sich groß.');
  }

}
