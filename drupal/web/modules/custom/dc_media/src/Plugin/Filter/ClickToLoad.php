<?php

declare(strict_types=1);

namespace Drupal\dc_media\Plugin\Filter;

use Drupal\Component\Utility\Html;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Render\RendererInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\dc_handbook\GuideMedia;
use Drupal\filter\Attribute\Filter;
use Drupal\filter\FilterProcessResult;
use Drupal\filter\Plugin\FilterBase;
use Drupal\filter\Plugin\FilterInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Macht aus einem Medienlink in eigener Zeile die Klick-zum-Laden-Anzeige.
 *
 * Läuft als letzter Filter, nach HTML-Prüfung und Linkerkennung. Vor dem Klick
 * geht keine Anfrage an den fremden Server (ADR-0065).
 */
#[Filter(
  id: 'dc_media_click_to_load',
  title: new TranslatableMarkup('Externe Videos und Bilder erst nach Klick laden'),
  type: FilterInterface::TYPE_TRANSFORM_IRREVERSIBLE,
  weight: 30,
)]
final class ClickToLoad extends FilterBase implements ContainerFactoryPluginInterface {

  public function __construct(array $configuration, $plugin_id, $plugin_definition, private readonly RendererInterface $renderer) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): self {
    return new self($configuration, $plugin_id, $plugin_definition, $container->get('renderer'));
  }

  public function process($text, $langcode): FilterProcessResult {
    $found = FALSE;
    $html = self::replace((string) $text, function (array $media) use (&$found): string {
      $found = TRUE;
      $build = ['#type' => 'component', '#component' => 'dc_theme:guide-media', '#props' => ['items' => [$media + ['title' => '']]]];
      return (string) $this->renderer->renderInIsolation($build);
    });
    $result = new FilterProcessResult($html);
    if ($found) {
      $result->setAttachments(['library' => ['core/components.dc_theme--guide-media']]);
    }
    return $result;
  }

  public function tips($long = FALSE): string {
    return (string) new TranslatableMarkup('Ein YouTube- oder Bild-Link in eigener Zeile wird als Video oder Bild gezeigt (Laden erst nach Klick).');
  }

  /**
   * Ersetzt Absätze, die nur aus einem Medienlink bestehen.
   *
   * @param string $html
   *   Gefiltertes HTML.
   * @param callable $render
   *   Bekommt das Ergebnis von GuideMedia::parse() und liefert das Markup.
   */
  public static function replace(string $html, callable $render): string {
    if (!str_contains($html, 'https://')) {
      return $html;
    }
    $dom = Html::load($html);
    $changed = FALSE;
    foreach (iterator_to_array($dom->getElementsByTagName('p')) as $p) {
      $link = NULL;
      foreach ($p->childNodes as $child) {
        if ($child instanceof \DOMElement && $child->tagName === 'a' && !$link) {
          $link = $child;
        }
        elseif (!($child instanceof \DOMText) || self::clean($child->textContent) !== '') {
          continue 2;
        }
      }
      if (!$link) {
        continue;
      }
      $href = $link->getAttribute('href');
      // Nur wenn der Linktext die Adresse selbst ist; benannte Links bleiben Links.
      // filter_url kürzt lange Adressen mit „…“.
      $label = self::clean($link->textContent);
      $short = str_ends_with($label, '…') ? substr($label, 0, -strlen('…')) : NULL;
      if ($label !== $href && ($short === NULL || $short === '' || !str_starts_with($href, $short))) {
        continue;
      }
      if (!($media = GuideMedia::parse($href))) {
        continue;
      }
      $fragment = Html::load($render($media));
      foreach (iterator_to_array($fragment->getElementsByTagName('body')->item(0)->childNodes) as $node) {
        $p->parentNode->insertBefore($dom->importNode($node, TRUE), $p);
      }
      $p->parentNode->removeChild($p);
      $changed = TRUE;
    }
    return $changed ? Html::serialize($dom) : $html;
  }

  private static function clean(string $text): string {
    return trim($text, " \t\r\n\u{00A0}");
  }

}
