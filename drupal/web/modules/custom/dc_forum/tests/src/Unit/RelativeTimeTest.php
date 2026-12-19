<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_forum\Unit;

use Drupal\dc_forum\RelativeTime;
use Drupal\dc_forum\Categories;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Group;

#[Group('dc_forum')]
final class RelativeTimeTest extends TestCase {

  public static function cases(): array {
    return [
      [30, 'gerade eben'], [5 * 60, 'vor 5 Min.'], [3 * 3600, 'vor 3 Std.'],
      [86400, 'gestern'], [3 * 86400, 'vor 3 Tagen'], [21 * 86400, 'vor 3 Wochen'],
      [90 * 86400, 'vor 3 Monaten'], [800 * 86400, 'vor 2 Jahren'],
    ];
  }

  #[DataProvider('cases')]
  public function testFormat(int $ago, string $expected): void {
    $this->assertSame($expected, RelativeTime::format(1_000_000_000 - $ago, 1_000_000_000));
  }

  public function testFutureTimestampIsNotNegative(): void {
    $this->assertSame('gerade eben', RelativeTime::format(2_000_000_000, 1_000_000_000));
  }

  public function testCategoryColorIsStableAndInRange(): void {
    foreach (range(1, 40) as $tid) {
      $c = Categories::colorFor($tid);
      $this->assertGreaterThanOrEqual(1, $c);
      $this->assertLessThanOrEqual(6, $c);
      $this->assertSame($c, Categories::colorFor($tid));
    }
    $this->assertSame(1, Categories::colorFor(1));
    $this->assertSame(1, Categories::colorFor(7));
  }

}
