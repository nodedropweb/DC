<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_community\Unit;

use Drupal\dc_community\BadgeCalculator;
use PHPUnit\Framework\TestCase;

/**
 * @group dc_community
 */
final class BadgeCalculatorTest extends TestCase {

  private function earned(array $stats, int $rep = 0): array {
    $all = $stats + ['up' => 0, 'down' => 0, 'accepted' => 0, 'answers' => 0, 'questions' => 0, 'days' => 0];
    $out = [];
    foreach ((new BadgeCalculator())->earned($all, $rep) as $b) {
      $out[$b['id']] = $b['tier'];
    }
    return $out;
  }

  public function testNewUserHasNothing(): void {
    $this->assertSame([], $this->earned([]));
  }

  public function testTiersAtThresholds(): void {
    $this->assertSame(['answers' => 1], $this->earned(['answers' => 1]));
    $this->assertSame(['answers' => 1], $this->earned(['answers' => 24]));
    $this->assertSame(['answers' => 2], $this->earned(['answers' => 25]));
    $this->assertSame(['answers' => 3], $this->earned(['answers' => 1000]));
    $this->assertArrayNotHasKey('recognition', $this->earned(['up' => 9]));
    $this->assertSame(1, $this->earned(['up' => 10])['recognition']);
  }

  public function testReputationQuestionsAndLoyalty(): void {
    $this->assertSame(1, $this->earned([], 100)['reputation']);
    $this->assertArrayNotHasKey('reputation', $this->earned([], 99));
    $this->assertSame(3, $this->earned([], 5000)['reputation']);
    $this->assertSame(2, $this->earned(['questions' => 10])['questions']);
    $this->assertSame(['loyalty' => 2], $this->earned(['days' => 400]));
  }

  public function testMissingStatsAreZero(): void {
    $this->assertSame([], array_column((new BadgeCalculator())->earned([], 0), 'id'));
  }

  public function testBadgeCarriesLabelTierAndDescription(): void {
    $badge = (new BadgeCalculator())->earned(['accepted' => 10], 0)[0];
    $this->assertSame('solutions', $badge['id']);
    $this->assertSame('Problemlöser · Silber', $badge['label']);
    $this->assertSame('Silber – ab 10: akzeptierte Antworten', $badge['description']);
  }

  public function testProgressShowsNextGoal(): void {
    $items = array_column((new BadgeCalculator())->progress(['answers' => 30], 0), NULL, 'id');
    $this->assertSame(2, $items['answers']['level']);
    $this->assertSame(100, $items['answers']['next']);
    $this->assertTrue($items['answers']['tiers'][1]['reached']);
    $this->assertFalse($items['answers']['tiers'][2]['reached']);
    $this->assertNull((new BadgeCalculator())->progress(['answers' => 500], 0)[0]['next']);
  }

}
