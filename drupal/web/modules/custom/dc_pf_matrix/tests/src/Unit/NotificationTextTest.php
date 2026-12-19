<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_pf_matrix\Unit;

use Drupal\dc_pf_matrix\NotificationText;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;

#[Group('dc_pf_matrix')]
#[CoversClass(\Drupal\dc_pf_matrix\NotificationText::class)]
final class NotificationTextTest extends UnitTestCase {

  public function testReplyContainsOnlyTitleAndLink(): void {
    $text = NotificationText::reply('Wie nutze ich Danse?', 'https://drupal.localhost/node/1');
    $this->assertSame('Neue Antwort auf „Wie nutze ich Danse?“: https://drupal.localhost/node/1', $text);
  }

  public function testControlCharactersAndNewlinesAreRemoved(): void {
    $text = NotificationText::reply("Titel\n\n**fett**\x00\t[x](http://evil)", 'https://x/n/1');
    $this->assertStringNotContainsString("\n", $text);
    $this->assertStringNotContainsString("\x00", $text);
    $this->assertStringStartsWith('Neue Antwort auf „Titel **fett** [x](http://evil)“', $text);
  }

  public function testLongTitlesAreTruncated(): void {
    $text = NotificationText::reply(str_repeat('ä', 500), 'https://x/n/1');
    $this->assertMatchesRegularExpression('/„ä{' . (NotificationText::MAX_TITLE - 1) . '}…“/u', $text);
  }

  public function testEmptyTitleFallsBack(): void {
    $this->assertSame('Neue Antwort bei Drupal Center: https://x/n/1', NotificationText::reply(" \n ", 'https://x/n/1'));
  }

  public function testGenericText(): void {
    $this->assertSame('Neue Benachrichtigung bei Drupal Center: https://x/', NotificationText::generic('https://x/'));
    $this->assertSame('Neues für dich bei Drupal Center (Abzeichen oder Anerkennung): https://x/abzeichen', NotificationText::personal('https://x/abzeichen'));
  }

  public function testQuestionTextHasTitleAndLinkButNoName(): void {
    $text = NotificationText::question("Wie\ngeht das?", 'https://example.invalid/node/1');
    $this->assertSame('Neue Frage bei Drupal Center: „Wie geht das?“. Magst du antworten? https://example.invalid/node/1', $text);
    $this->assertSame('Neue Frage bei Drupal Center, magst du antworten? https://example.invalid/node/1', NotificationText::question('', 'https://example.invalid/node/1'));
  }

}
