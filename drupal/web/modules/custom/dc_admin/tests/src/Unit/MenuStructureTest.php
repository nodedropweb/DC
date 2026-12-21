<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_admin\Unit;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

/**
 * Prüft die Ordnung der Verwaltung: jeder Eintrag hat Titel, Beschreibung, ein Ziel und einen vorhandenen Elternpunkt (ADR-0084).
 */
#[Group('dc_admin')]
final class MenuStructureTest extends TestCase {

  /** @return array<string, array<string, mixed>> */
  private function links(): array {
    return Yaml::parseFile(dirname(__DIR__, 3) . '/dc_admin.links.menu.yml');
  }

  public function testEveryLinkIsComplete(): void {
    foreach ($this->links() as $id => $link) {
      $this->assertNotEmpty($link['title'], "$id ohne Titel");
      $this->assertNotEmpty($link['description'], "$id ohne Beschreibung");
      $this->assertTrue(isset($link['route_name']) xor isset($link['url']), "$id braucht genau ein Ziel (route_name oder url)");
    }
  }

  public function testParentsExistAndSectionsAreShallow(): void {
    $links = $this->links();
    foreach ($links as $id => $link) {
      if ($id === 'dc_admin.overview') {
        $this->assertSame('system.admin', $link['parent']);
        continue;
      }
      $this->assertArrayHasKey($link['parent'], $links, "$id hat einen unbekannten Elternpunkt");
    }
    $sections = array_filter($links, static fn (array $l): bool => ($l['parent'] ?? '') === 'dc_admin.overview');
    $this->assertCount(5, $sections, 'Fünf Bereiche.');
  }

  public function testEverySectionHasAPageRoute(): void {
    $routes = Yaml::parseFile(dirname(__DIR__, 3) . '/dc_admin.routing.yml');
    foreach ($this->links() as $id => $link) {
      if (isset($link['route_name']) && str_starts_with($link['route_name'], 'dc_admin.')) {
        $this->assertArrayHasKey($link['route_name'], $routes, "Route für $id fehlt");
      }
    }
  }

  public function testRoutesAreProtected(): void {
    $routes = Yaml::parseFile(dirname(__DIR__, 3) . '/dc_admin.routing.yml');
    $permissions = Yaml::parseFile(dirname(__DIR__, 3) . '/dc_admin.permissions.yml');
    $this->assertArrayHasKey('access dc admin', $permissions);
    foreach ($routes as $id => $route) {
      if ($id === 'dc_admin.overview') {
        $this->assertSame('access dc admin', $route['requirements']['_permission']);
        continue;
      }
      // Bereiche prüfen das Recht und, ob mindestens eine ihrer Seiten erreichbar ist.
      $this->assertSame('\\Drupal\\dc_admin\\Access\\SectionAccess::check', $route['requirements']['_custom_access'], "$id ohne Zugriffsprüfung");
      $this->assertSame($id, $route['defaults']['_dc_section'], "$id kennt seinen Bereich nicht");
    }
  }

  public function testNoDuplicateTitlesInOneSection(): void {
    $seen = [];
    foreach ($this->links() as $id => $link) {
      $key = $link['parent'] . '|' . $link['title'];
      $this->assertArrayNotHasKey($key, $seen, "Doppelter Titel in $id");
      $seen[$key] = TRUE;
    }
  }

}
