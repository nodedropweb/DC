<?php

declare(strict_types=1);

namespace Drupal\dc_forum\Plugin\Filter;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\filter\Attribute\Filter;
use Drupal\filter\FilterProcessResult;
use Drupal\filter\Plugin\FilterBase;
use Drupal\filter\Plugin\FilterInterface;

/**
 * Sprache für Codeblöcke wie in Obsidian: ```php, Code, ``` oder „php“ in der ersten Zeile des Blocks.
 *
 * Läuft vor der HTML-Prüfung. Ergebnis ist <pre><code class="language-php">, das die
 * Hervorhebung (highlight.js, Modul dc_highlight) einfärbt (ADR-0045, ADR-0075).
 */
#[Filter(
  id: 'dc_forum_fenced_code',
  title: new TranslatableMarkup('Codeblöcke: Sprache aus ```sprache oder erster Zeile'),
  type: FilterInterface::TYPE_MARKUP_LANGUAGE,
  weight: -20,
)]
final class FencedCode extends FilterBase {

  /**
   * Erlaubte Sprachnamen (Kleinschreibung) und ihre Schreibweise im Klassennamen.
   */
  public const LANGUAGES = [
    'php' => 'php', 'js' => 'javascript', 'javascript' => 'javascript', 'css' => 'css', 'html' => 'html', 'xml' => 'xml',
    'twig' => 'twig', 'yaml' => 'yaml', 'yml' => 'yaml', 'json' => 'json', 'bash' => 'bash', 'sh' => 'bash', 'shell' => 'bash',
    'sql' => 'sql', 'apache' => 'apache', 'htaccess' => 'apache', 'nginx' => 'nginx', 'diff' => 'diff', 'patch' => 'diff',
  ];

  public function process($text, $langcode): FilterProcessResult {
    return new FilterProcessResult(self::convert((string) $text));
  }

  public function tips($long = FALSE): string {
    return (string) new TranslatableMarkup('Code: ```php, Zeilenumbruch, Code, ``` – oder im Codeblock „php“ in die erste Zeile schreiben.');
  }

  /**
   * Wandelt Zaunblöcke und Sprachzeilen in Codeblöcke mit Sprachklasse um.
   */
  public static function convert(string $html): string {
    if (!str_contains($html, '```') && !str_contains($html, '<pre')) {
      return $html;
    }
    $plain = static function (string $inner): string {
      $inner = preg_replace('~</p>\s*<p[^>]*>~i', "\n", $inner);
      $inner = preg_replace('~<br\s*/?>~i', "\n", $inner);
      return trim(strip_tags($inner), "\r\n");
    };
    $block = static fn (string $language, string $code): string => '<pre><code' . ($language !== '' ? ' class="language-' . $language . '"' : '') . '>' . $code . '</code></pre>';
    $name = static fn (string $given): string => self::LANGUAGES[strtolower($given)] ?? '';

    // 1. Zaun in getrennten Absätzen: <p>```php</p><p>Code</p><p>```</p>
    $html = preg_replace_callback('~<p>\s*```([A-Za-z0-9+#-]*)\s*</p>(.*?)<p>\s*```\s*</p>~s', static fn (array $m): string => $block($name($m[1]), $plain($m[2])), $html);
    // 2. Zaun in einem Absatz mit Zeilenumbrüchen.
    $html = preg_replace_callback('~<p>\s*```([A-Za-z0-9+#-]*)\s*(?:<br\s*/?>|\n)(.*?)(?:<br\s*/?>|\n)\s*```\s*</p>~s', static fn (array $m): string => $block($name($m[1]), $plain($m[2])), $html);
    // 3. Codeblock aus dem Editor: erste Zeile ist ein Sprachname.
    $html = preg_replace_callback('~<pre><code(?: class="language-([A-Za-z0-9+#-]+)")?>(.*?)</code></pre>~s', static function (array $m) use ($name): string {
      $given = strtolower($m[1] ?? '');
      if ($given !== '' && $given !== 'plaintext') {
        return $m[0];
      }
      if (preg_match('~^\s*([A-Za-z]+)[ \t]*(?:\r?\n|<br\s*/?>)(.+)$~s', $m[2], $first) && $name($first[1]) !== '') {
        return '<pre><code class="language-' . $name($first[1]) . '">' . $first[2] . '</code></pre>';
      }
      return $m[0];
    }, $html);
    return $html;
  }

}
