<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_community\Unit;

use Drupal\dc_community\BadgeCalculator;
use PHPUnit\Framework\TestCase;

/**
 * @group dc_community
 */
final class BadgeCalculatorTest extends TestCase {

  private function ids(array $stats, int $rep): array {
    return array_column((new BadgeCalculator())->earned($stats + ['up' => 0, 'down' => 0, 'accepted' => 0, 'answers' => 0], $rep), 'id');
  }

  public function testNewUserHasNoBadges(): void {
    $this->assertSame([], $this->ids([], 0));
  }

  public function testFirstAnswerAndSolver(): void {
    $this->assertSame(['first_answer'], $this->ids(['answers' => 1], 0));
    $this->assertSame(['first_answer', 'problem_solver'], $this->ids(['answers' => 1, 'accepted' => 1], 15));
  }

  public function testThresholds(): void {
    $this->assertNotContains('helpful', $this->ids(['up' => 9], 90));
    $this->assertContains('helpful', $this->ids(['up' => 10], 100));
    $this->assertContains('respected', $this->ids([], 100));
    $this->assertNotContains('respected', $this->ids([], 99));
    $this->assertContains('expert', $this->ids(['accepted' => 10, 'answers' => 10], 150));
  }

  public function testBadgesCarryLabelAndDescription(): void {
    $badge = (new BadgeCalculator())->earned(['up' => 0, 'down' => 0, 'accepted' => 1, 'answers' => 1], 15)[1];
    $this->assertSame('Problemlöser', $badge['label']);
    $this->assertNotSame('', $badge['description']);
  }

}
