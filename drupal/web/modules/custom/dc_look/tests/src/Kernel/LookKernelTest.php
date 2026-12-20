<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_look\Kernel;

use Drupal\Core\PageCache\RequestPolicyInterface;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

#[Group('dc_look')]
#[RunTestsInSeparateProcesses]
final class LookKernelTest extends KernelTestBase {

  protected static $modules = ['system', 'block', 'dc_look'];

  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system']);
    $this->container->get('theme_installer')->install(['dc_theme', 'dc_eu']);
    $this->config('system.theme')->set('default', 'dc_theme')->save();
  }

  public function testChosenTheme(): void {
    $negotiator = $this->container->get('dc_look.theme_negotiator');
    $match = $this->container->get('current_route_match');
    foreach (['dc_eu' => 'dc_eu', 'dc_theme' => 'dc_theme', 'stark' => NULL, '' => NULL] as $value => $expected) {
      $this->container->get('request_stack')->push(new Request([], [], [], ['dc_layout' => $value]));
      $this->assertSame($expected !== NULL, $negotiator->applies($match), "Cookie '$value'");
      $this->assertSame($expected, $negotiator->determineActiveTheme($match));
      $this->container->get('request_stack')->pop();
    }
    // Ein Array als Cookie darf nicht zum Fehler führen.
    $this->container->get('request_stack')->push(new Request([], [], [], ['dc_layout' => ['x']]));
    $this->assertFalse($negotiator->applies($match));
    $this->container->get('request_stack')->pop();
  }

  public function testHeaderHasContextualLinks(): void {
    $groups = array_map(static fn (array $definition): string => (string) $definition['group'], $this->container->get('plugin.manager.menu.contextual_link')->getDefinitions());
    $this->assertSame('dc_header', $groups['dc_look_header_menu'] ?? NULL);
    $this->assertSame('dc_header', $groups['dc_look_header_blocks'] ?? NULL);
  }

  public function testNoPageCacheWithCookie(): void {
    $policy = $this->container->get('page_cache_request_policy');
    $this->assertSame(RequestPolicyInterface::DENY, $policy->check(Request::create('/', 'GET', [], ['dc_layout' => 'dc_eu'])));
  }

}
