<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_usergroups\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use Drupal\dc_usergroups\Controller\UsergroupsController;

/**
 * Kernel-Test: Usergroup-Liste (Inhaltstyp, Seite, Startdaten, Redaktionsrolle).
 *
 * @group dc_usergroups
 */
final class UsergroupsKernelTest extends KernelTestBase {

  protected static $modules = ['system', 'user', 'field', 'text', 'filter', 'options', 'link', 'node', 'block', 'path_alias', 'dc_usergroups'];

  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('path_alias');
    $this->installEntitySchema('node');
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['system', 'node', 'filter', 'dc_usergroups']);
    $this->container->get('theme_installer')->install(['dc_theme']);
    $this->config('system.theme')->set('default', 'dc_theme')->save();
    $this->container->get('theme.manager')->setActiveTheme($this->container->get('theme.initialization')->initTheme('dc_theme'));
    user_role_grant_permissions('anonymous', ['access content']);
    $this->container->get('router.builder')->rebuild();
    User::create(['name' => 'anon', 'status' => 0])->save();
  }

  private function group(string $title, string $country, string $status, array $links, bool $published = TRUE): Node {
    $node = Node::create([
      'type' => 'usergroup', 'title' => $title, 'status' => (int) $published,
      'field_ug_country' => $country, 'field_ug_status' => $status,
      'field_ug_links' => $links,
    ]);
    $node->save();
    return $node;
  }

  private function page(): string {
    $this->container->get('current_user')->setAccount(User::getAnonymousUser());
    $build = UsergroupsController::create($this->container)->page();
    return (string) $this->container->get('renderer')->renderRoot($build);
  }

  public function testGroupedByCountryAndActiveFirst(): void {
    $this->group('Zeta', 'de', 'dormant', [['uri' => 'https://example.org/z', 'title' => 'Z']]);
    $this->group('Alpha', 'de', 'active', [['uri' => 'https://example.org/a', 'title' => 'A']]);
    $this->group('Wien', 'at', 'active', [['uri' => 'https://example.at/', 'title' => '']]);
    $html = $this->page();
    $this->assertLessThan(strpos($html, 'Zeta'), strpos($html, 'Alpha'), 'Aktive vor ruhenden.');
    $this->assertLessThan(strpos($html, 'Wien'), strpos($html, 'Zeta'), 'Deutschland vor Österreich.');
    $this->assertStringContainsString('Derzeit ruhend', $html);
    $this->assertStringContainsString('example.at', $html, 'Beschriftung aus dem Hostnamen.');
  }

  public function testUnpublishedAndUnsafeLinksAreHidden(): void {
    $this->group('Entwurf', 'de', 'active', [['uri' => 'https://example.org/e', 'title' => 'E']], FALSE);
    $this->group('Mit Link', 'de', 'active', [
      ['uri' => 'https://example.org/ok', 'title' => 'Gut'],
      ['uri' => 'internal:/node/1', 'title' => 'Intern'],
    ]);
    $html = $this->page();
    $this->assertStringNotContainsString('Entwurf', $html);
    $this->assertStringContainsString('https://example.org/ok', $html);
    $this->assertStringNotContainsString('internal:', $html);
    $this->assertStringContainsString('noopener', $html);
  }

  public function testSeedDataIsValidAndIdempotent(): void {
    $this->container->get('module_handler')->loadInclude('dc_usergroups', 'install');
    $created = dc_usergroups_seed();
    $this->assertGreaterThan(10, $created);
    $this->assertSame(0, dc_usergroups_seed(), 'Zweiter Lauf legt nichts neu an.');
    $nodes = Node::loadMultiple();
    foreach ($nodes as $node) {
      $this->assertContains($node->get('field_ug_status')->value, ['active', 'unverified', 'dormant']);
      $this->assertNotEmpty($node->get('field_ug_source')->value, $node->label() . ': Quelle fehlt.');
      $this->assertGreaterThan(0, $node->get('field_ug_links')->count(), $node->label() . ': Links fehlen.');
      foreach ($node->get('field_ug_links') as $item) {
        $this->assertMatchesRegularExpression('#^https?://#', (string) $item->uri);
      }
    }
    $html = $this->page();
    $this->assertStringContainsString('Berlin', $html);
    $this->assertStringContainsString('Schweiz', $html);
  }

  public function testEditorRoleCanManageUsergroupsOnly(): void {
    $role = Role::load('usergroup_editor');
    $this->assertNotNull($role);
    foreach (['create usergroup content', 'edit any usergroup content', 'delete any usergroup content'] as $perm) {
      $this->assertTrue($role->hasPermission($perm), $perm);
    }
    $this->assertFalse($role->hasPermission('administer nodes'));
    $this->assertFalse($role->hasPermission('administer users'));
  }

  public function testEmptyPageHasHint(): void {
    $this->assertStringContainsString('Noch keine Einträge', $this->page());
  }

}
