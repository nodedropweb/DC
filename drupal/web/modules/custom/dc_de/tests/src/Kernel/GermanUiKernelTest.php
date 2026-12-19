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

  public function testCommentMoverStringsAreTranslated(): void {
    $t = static fn (string $s, array $a = []): string => (string) t($s, $a, ['langcode' => 'de']);
    $this->assertSame('Ausschneiden', $t('Cut'));
    $this->assertSame('Einfügen', $t('Paste'));
    $this->assertSame('Zwischenablage leeren', $t('Clear clipboard'));
    $this->assertSame('Die Zwischenablage ist leer.', $t('The clipboard is empty.'));
    $this->assertSame('3 Kommentare liegen in der Zwischenablage.', $t('There are @number comments on the clipboard.', ['@number' => 3]));
    $this->assertSame('Du hast 2 Kommentar(e) eingefügt.', $t('You have pasted @pasted comment(s).', ['@pasted' => 2]));
  }

  public function testStringsFromLocalizeDrupalOrgFillGapsAndOursWin(): void {
    $t = static fn (string $s): string => (string) t($s, [], ['langcode' => 'de']);
    // Nur in der Datei von localize.drupal.org vorhanden:
    $this->assertSame('Formulare', $t('Forms'));
    $this->assertSame('Textkörper', $t('Body'));
    // Unsere Auswahl gewinnt gegen localize.drupal.org („darf nicht länger sein als“):
    $this->assertSame('- Wert auswählen -', $t('- Select a value -'));
    $this->assertSame('%name: darf höchstens @max Zeichen lang sein.', $t('%name: may not be longer than @max characters.'));
  }

}

