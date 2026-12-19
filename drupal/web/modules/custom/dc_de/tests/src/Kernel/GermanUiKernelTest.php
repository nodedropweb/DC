<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_de\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Deutsch ist Standardsprache, Kernbegriffe sind ohne Netzabruf übersetzt.
 *
 */

#[Group('dc_de')]
#[RunTestsInSeparateProcesses]
class GermanUiKernelTest extends KernelTestBase {

  protected static $modules = ['system', 'user', 'language', 'locale'];

  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system', 'language']);
    $this->installSchema('locale', ['locales_source', 'locales_target', 'locales_location']);
    $this->installEntitySchema('configurable_language');
    $this->container->get('module_installer')->install(['dc_de']);
  }

  public function testGermanIsDefaultWithoutUrlPrefix(): void {
    $this->assertSame('de', $this->config('system.site')->get('default_langcode'));
    $this->assertSame('', $this->config('language.negotiation')->get('url.prefixes.de'));
    $this->assertSame('Anonym', $this->config('user.settings')->get('anonymous'));
    $this->assertSame('Europe/Berlin', $this->config('system.date')->get('timezone.default'));
  }

  public function testCoreStringsAreTranslated(): void {
    $this->assertSame('Speichern', (string) t('Save', [], ['langcode' => 'de']));
    $this->assertSame('Antwort schreiben', (string) t('Add new comment', [], ['langcode' => 'de']));
    $this->assertSame('Abmelden', (string) t('Log out', [], ['langcode' => 'de']));
  }

}
