<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_media\Kernel;

use Drupal\dc_media\Plugin\Filter\ClickToLoad;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel-Test: welche Links zu Klick-zum-Laden-Medien werden (ADR-0065).
 */
#[Group('dc_media')]
#[RunTestsInSeparateProcesses]
final class MediaKernelTest extends KernelTestBase {

  protected static $modules = [
    'system', 'user', 'field', 'text', 'filter', 'node', 'options', 'link', 'comment', 'block', 'path_alias', 'file', 'image',
    'votingapi', 'editor', 'ckeditor5', 'ckeditor5_fullscreen', 'klaro', 'dc_community', 'dc_profile', 'dc_handbook', 'dc_media',
  ];

  private function run1(string $html): string {
    return ClickToLoad::replace($html, static fn (array $m): string => '<div data-type="' . $m['type'] . '"></div>');
  }

  public function testMediaOnOwnLine(): void {
    $video = 'https://www.youtube.com/watch?v=dQw4w9WgXcQ';
    $this->assertStringContainsString('data-type="video"', $this->run1('<p><a href="' . $video . '">' . $video . '</a></p>'));
    $image = 'https://example.org/' . str_repeat('lang/', 30) . 'bild.png';
    $out = $this->run1('<p><a href="' . $image . '">' . mb_substr($image, 0, 71) . '…</a>&nbsp;</p>');
    $this->assertStringContainsString('data-type="image"', $out);
    $this->assertStringNotContainsString('<p>', $out);
  }

  public function testOtherLinksStayLinks(): void {
    $video = 'https://youtu.be/dQw4w9WgXcQ';
    foreach ([
      '<p>Schau mal <a href="' . $video . '">' . $video . '</a></p>',
      '<p><a href="' . $video . '">mein Video</a></p>',
      '<p><a href="https://example.org/seite">https://example.org/seite</a></p>',
      '<p><a href="http://example.org/a.png">http://example.org/a.png</a></p>',
      '<pre><code>' . $video . '</code></pre>',
    ] as $html) {
      $this->assertSame($html, $this->run1($html));
    }
  }

}
