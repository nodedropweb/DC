<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_community\Unit;

use Drupal\dc_community\ReputationCalculator;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Group;

#[Group('dc_community')]
final class ReputationCalculatorTest extends TestCase {

  public function testWeights(): void {
    $c = new ReputationCalculator();
    $this->assertSame(0, $c->score(0, 0, 0));
    $this->assertSame(10, $c->score(1, 0, 0));
    $this->assertSame(15, $c->score(0, 0, 1));
    $this->assertSame(10 * 3 - 2 * 2 + 15, $c->score(3, 2, 1));
  }

  public function testNeverNegative(): void {
    $this->assertSame(0, (new ReputationCalculator())->score(0, 50, 0));
  }

}
