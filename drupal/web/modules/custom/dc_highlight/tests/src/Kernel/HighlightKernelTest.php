<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_highlight\Kernel;

use Drupal\filter\Entity\FilterFormat;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Die Hervorhebung lädt nichts von fremden Servern.
 */
#[Group('dc_highlight')]
#[RunTestsInSeparateProcesses]
final class HighlightKernelTest extends KernelTestBase {

  protected static $modules = ['system', 'user', 'filter', 'editor', 'ckeditor5', 'highlight_js', 'dc_highlight'];

  public function testNoExternalLibraries(): void {
    $libraries = $this->container->get('library.discovery')->getLibrariesByExtension('highlight_js');
    $this->assertNotEmpty($libraries);
    foreach ($libraries as $name => $library) {
      foreach (array_merge($library['js'], $library['css']) as $asset) {
        $this->assertNotSame('external', $asset['type'], "$name lädt {$asset['data']}");
      }
    }
    foreach ($libraries['highlight_js.js']['js'] as $asset) {
      $this->assertFileExists(DRUPAL_ROOT . '/' . ltrim($asset['data'], '/'));
    }
    $this->assertNotEmpty($libraries['highlight_js.custom']['js']);
  }

  public function testNewForumFormatGetsFilter(): void {
    FilterFormat::create(['format' => 'forum_html', 'name' => 'Forum'])->save();
    $this->assertTrue(FilterFormat::load('forum_html')->filters('highlight_js')->status);
  }

}
