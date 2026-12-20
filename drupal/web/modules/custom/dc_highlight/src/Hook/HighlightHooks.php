<?php

declare(strict_types=1);

namespace Drupal\dc_highlight\Hook;

use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\filter\FilterFormatInterface;

/**
 * Keine Anfrage an fremde Server: Die Bibliotheken von highlight_js zeigen auf lokale Dateien.
 */
final class HighlightHooks {

  /**
   * Textformate, in denen Code hervorgehoben wird.
   */
  public const FORMATS = ['forum_html', 'handbook_html', 'news_html'];

  public function __construct(private readonly ModuleExtensionList $modules) {}

  /**
   * @param array<string,array<string,mixed>> $libraries
   */
  #[Hook('library_info_alter')]
  public function libraryInfoAlter(array &$libraries, string $extension): void {
    if ($extension !== 'highlight_js') {
      return;
    }
    $path = '/' . $this->modules->getPath('dc_highlight');
    // Alles Externe entfernen. Die Farben kommen aus dem Theme, deshalb bleiben die Stil-Bibliotheken leer.
    foreach ($libraries as &$library) {
      foreach ($library['js'] ?? [] as $file => $options) {
        if (str_contains($file, '//')) {
          unset($library['js'][$file]);
        }
      }
      foreach ($library['css'] ?? [] as $group => $files) {
        foreach ($files as $file => $options) {
          if (str_contains($file, '//')) {
            unset($library['css'][$group][$file]);
          }
        }
      }
    }
    unset($library);
    $local = [];
    foreach (['highlight.min.js', 'languages/twig.min.js', 'languages/apache.min.js', 'languages/nginx.min.js'] as $file) {
      $local[$path . '/vendor/' . $file] = ['minified' => TRUE];
    }
    $libraries['highlight_js.js'] = ['js' => $local];
    // Eigener Start statt des Skripts des Moduls: Das färbt auch den Editor und Code im Fließtext.
    $libraries['highlight_js.custom'] = [
      'js' => [$path . '/js/highlight.js' => []],
      'dependencies' => ['core/drupal', 'core/once', 'highlight_js/highlight_js.js'],
    ];
  }

  /**
   * Schaltet den Filter auch bei Formaten ein, die erst später angelegt werden.
   */
  #[Hook('filter_format_presave')]
  public function formatPresave(FilterFormatInterface $format): void {
    if ($format->isNew() && !$format->isSyncing() && in_array($format->id(), self::FORMATS, TRUE)) {
      $format->setFilterConfig('highlight_js', ['status' => TRUE, 'weight' => 100]);
    }
  }

}
