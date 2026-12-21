<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_mediathek\Kernel;

use Drupal\editor\Entity\Editor;
use Drupal\filter\Entity\FilterFormat;
use Drupal\image\Entity\ImageStyle;
use Drupal\KernelTests\KernelTestBase;
use Drupal\responsive_image\Entity\ResponsiveImageStyle;
use Drupal\file\Entity\File;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel-Test: Bildstile, responsiver Bildstil und Editor-Einrichtung der Mediathek (ADR-0080).
 */
#[Group('dc_mediathek')]
#[RunTestsInSeparateProcesses]
final class MediathekKernelTest extends KernelTestBase {

  protected static $modules = [
    'system', 'user', 'field', 'file', 'image', 'text', 'filter', 'editor', 'ckeditor5', 'breakpoint',
    'responsive_image', 'media', 'media_library', 'views', 'colorbox', 'dc_mediathek',
  ];

  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('file');
    $this->installConfig(['system', 'image', 'filter', 'dc_mediathek']);
  }

  public function testImageStylesScaleToWebp(): void {
    foreach ([480, 750, 1080, 1240, 1536, 1920] as $width) {
      $style = ImageStyle::load("dc_w$width");
      $this->assertNotNull($style, "dc_w$width");
      $effects = array_map(static fn ($e) => $e->getPluginId(), iterator_to_array($style->getEffects()));
      $this->assertSame(['image_scale', 'image_convert'], array_values($effects));
      $scale = array_values(iterator_to_array($style->getEffects()))[0]->getConfiguration()['data'];
      $this->assertSame($width, $scale['width']);
      $this->assertFalse($scale['upscale'], 'Kleine Bilder werden nicht aufgeblasen.');
    }
  }

  public function testResponsiveStyleOffersAllWidths(): void {
    $style = ResponsiveImageStyle::load('dc_inhalt');
    $this->assertNotNull($style);
    $this->assertSame('dc_w750', $style->getFallbackImageStyle());
    $mapping = $style->getImageStyleMappings()[0];
    $this->assertSame('sizes', $mapping['image_mapping_type']);
    $this->assertSame(['dc_w480', 'dc_w750', 'dc_w1080', 'dc_w1240', 'dc_w1536'], $mapping['image_mapping']['sizes_image_styles']);
    $this->assertStringContainsString('100vw', $mapping['image_mapping']['sizes'], 'Auf dem Handy volle Breite.');
    // Ein Bild mit der Breite eines Handys (3-fach) und eines Tablets (2-fach) muss ohne Qualitätsverlust möglich sein.
    $this->assertNotNull(ImageStyle::load('dc_w1240'), 'iPhone 17 (393 x 3) und Pro (402 x 3)');
    $this->assertNotNull(ImageStyle::load('dc_w1536'), '768 x 2 am Laptop und Tablet');
  }

  public function testSmallerViewModesHaveTheirOwnResponsiveStyles(): void {
    foreach (['inhalt_mittel' => '384px', 'inhalt_klein' => '192px'] as $mode => $width) {
      $style = ResponsiveImageStyle::load("dc_$mode");
      $this->assertNotNull($style, $mode);
      $this->assertStringContainsString($width, $style->getImageStyleMappings()[0]['image_mapping']['sizes']);
      $this->assertNotNull(\Drupal::entityTypeManager()->getStorage('entity_view_mode')->load("media.$mode"));
    }
  }

  public function testUploadedImagesGetSrcset(): void {
    $this->installSchema('file', ['file_usage']);
    $image = imagecreatetruecolor(1000, 600);
    ob_start();
    imagepng($image);
    file_put_contents('public://hoch.png', (string) ob_get_clean());
    $file = File::create(['uri' => 'public://hoch.png', 'filename' => 'hoch.png', 'status' => 1]);
    $file->save();
    $filter = $this->container->get('plugin.manager.filter')->createInstance('dc_mediathek_responsive_image');
    $html = '<p>Text</p><img src="/x.png" alt="Bild" width="1000" height="600" data-entity-type="file" data-entity-uuid="' . $file->uuid() . '">';
    $out = (string) $filter->process($html, 'de');
    $this->assertStringContainsString('srcset="', $out);
    foreach (['dc_w480', 'dc_w750', 'dc_w1080'] as $style) {
      $this->assertStringContainsString("/styles/$style/", $out);
    }
    $this->assertStringContainsString('1000w', $out, 'Das letzte Bild ist so breit wie das Original, nicht größer.');
    $this->assertStringNotContainsString('dc_w1240', $out, 'Größere Stile als das Original werden nicht angeboten.');
    $this->assertStringContainsString('loading="lazy"', $out);
    $this->assertStringContainsString('sizes="(min-width: 52rem)', $out);
    $this->assertStringContainsString('alt="Bild"', $out);
    // Ein Bild ohne Dateiverweis bleibt unverändert.
    $this->assertStringNotContainsString('srcset', (string) $filter->process('<img src="/a.png" alt="a">', 'de'));
  }

  public function testNewsEditorEmbedsMedia(): void {
    FilterFormat::create(['format' => 'news_html', 'name' => 'Neuigkeiten', 'filters' => [
      'filter_html' => ['status' => TRUE, 'weight' => -10, 'settings' => ['allowed_html' => '<p> <img src alt>', 'filter_html_help' => TRUE, 'filter_html_nofollow' => TRUE]],
    ]])->save();
    Editor::create(['format' => 'news_html', 'editor' => 'ckeditor5', 'settings' => ['toolbar' => ['items' => ['bold', 'drupalInsertImage', 'undo']], 'plugins' => []]])->save();
    $this->container->get('module_handler')->loadInclude('dc_mediathek', 'install');
    dc_mediathek_configure();
    dc_mediathek_configure();

    $format = FilterFormat::load('news_html');
    $this->assertTrue($format->filters('media_embed')->status);
    $this->assertSame('inhalt', $format->filters('media_embed')->settings['default_view_mode']);
    $this->assertSame(['inhalt' => 'inhalt', 'inhalt_mittel' => 'inhalt_mittel', 'inhalt_klein' => 'inhalt_klein'], $format->filters('media_embed')->settings['allowed_view_modes']);
    $this->assertTrue(Editor::load('news_html')->getSettings()['plugins']['media_media']['allow_view_mode_override'], 'Die Anzeige lässt sich am Bild wählen.');
    $this->assertSame(1, substr_count($format->filters('filter_html')->settings['allowed_html'], '<drupal-media'), 'Zweimal ausführen darf nichts verdoppeln.');
    $items = Editor::load('news_html')->getSettings()['toolbar']['items'];
    $this->assertSame(['bold', 'drupalInsertImage', 'drupalMedia', 'undo'], $items, 'Der Bildknopf bleibt (sonst werden vorhandene Bilder zu HTML-Objekten), der Medienknopf kommt dazu.');
  }

}
