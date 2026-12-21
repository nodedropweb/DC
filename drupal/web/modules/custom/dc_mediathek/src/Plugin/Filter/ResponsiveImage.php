<?php

declare(strict_types=1);

namespace Drupal\dc_mediathek\Plugin\Filter;

use Drupal\Component\Utility\Html;
use Drupal\Core\Entity\EntityRepositoryInterface;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\file\FileInterface;
use Drupal\filter\Attribute\Filter;
use Drupal\filter\FilterProcessResult;
use Drupal\filter\Plugin\FilterBase;
use Drupal\filter\Plugin\FilterInterface;
use Drupal\image\Entity\ImageStyle;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Gibt hochgeladene Bilder (img mit data-entity-uuid) mobil optimiert aus (ADR-0081).
 *
 * Bilder aus dem Editor-Upload, zum Beispiel im Forum, liegen als Datei vor, nicht als Medium. Der Filter macht daraus ein
 * Bild mit "srcset" und "sizes" aus den Bildstilen dc_w480 bis dc_w1536 (WebP) und lädt es erst beim Scrollen.
 * Läuft nach "Dateiverweise" (editor_file_reference).
 */
#[Filter(
  id: 'dc_mediathek_responsive_image',
  title: new TranslatableMarkup('Hochgeladene Bilder mobil optimiert (srcset)'),
  type: FilterInterface::TYPE_TRANSFORM_IRREVERSIBLE,
  weight: 12,
)]
final class ResponsiveImage extends FilterBase implements ContainerFactoryPluginInterface {

  /** Breiten der Bildstile, die für den Text benutzt werden (die letzte Größe, 1920, ist nur für Lightbox-Ansichten). */
  public const WIDTHS = [480, 750, 1080, 1240, 1536];

  public const SIZES = '(min-width: 52rem) 768px, calc(100vw - 2rem)';

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    private readonly EntityRepositoryInterface $entityRepository,
    private readonly FileUrlGeneratorInterface $fileUrlGenerator,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static($configuration, $plugin_id, $plugin_definition, $container->get('entity.repository'), $container->get('file_url_generator'));
  }

  public function process($text, $langcode): FilterProcessResult {
    $result = new FilterProcessResult($text);
    if (!str_contains($text, 'data-entity-uuid')) {
      return $result;
    }
    $dom = Html::load($text);
    $xpath = new \DOMXPath($dom);
    foreach ($xpath->query('//img[@data-entity-type="file" and @data-entity-uuid]') as $img) {
      $file = $this->entityRepository->loadEntityByUuid('file', $img->getAttribute('data-entity-uuid'));
      if (!$file instanceof FileInterface || !in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], TRUE)) {
        continue;
      }
      $width = (int) $img->getAttribute('width');
      if ($width <= 0) {
        $size = getimagesize($file->getFileUri());
        $width = $size ? (int) $size[0] : 0;
      }
      $candidates = $this->candidates($file->getFileUri(), $width);
      if (!$candidates) {
        continue;
      }
      $img->setAttribute('srcset', implode(', ', array_map(static fn (array $c): string => $c['url'] . ' ' . $c['width'] . 'w', $candidates)));
      $img->setAttribute('sizes', self::SIZES);
      // Rückfall für Browser ohne srcset: die mittlere Größe.
      $img->setAttribute('src', $candidates[min(1, count($candidates) - 1)]['url']);
      $img->setAttribute('loading', 'lazy');
      $img->setAttribute('decoding', 'async');
      $result->addCacheableDependency($file);
    }
    return $result->setProcessedText(Html::serialize($dom));
  }

  /**
   * Bildstile für ein Bild der Breite $width: alle kleineren Stile plus der erste, der das Bild ganz abdeckt.
   *
   * @return list<array{url: string, width: int}>
   */
  private function candidates(string $uri, int $width): array {
    $list = [];
    foreach (self::WIDTHS as $style_width) {
      $style = ImageStyle::load("dc_w$style_width");
      if (!$style) {
        continue;
      }
      $reaches = $width > 0 && $style_width >= $width;
      $list[] = [
        'url' => $this->fileUrlGenerator->transformRelative($style->buildUrl($uri)),
        'width' => $reaches ? $width : $style_width,
      ];
      if ($reaches) {
        break;
      }
    }
    return $list;
  }

}
