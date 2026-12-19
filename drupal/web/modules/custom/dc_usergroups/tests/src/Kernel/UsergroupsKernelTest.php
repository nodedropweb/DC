<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_usergroups\Kernel;

use Drupal\file\Entity\File;
use Drupal\KernelTests\KernelTestBase;
use Symfony\Component\HttpFoundation\Request;
use Drupal\node\Entity\Node;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use Drupal\dc_usergroups\Controller\UsergroupsController;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel-Test: Usergroup-Liste (Inhaltstyp, Seite, Startdaten, Redaktionsrolle).
 *
 */

#[Group('dc_usergroups')]
#[RunTestsInSeparateProcesses]
final class UsergroupsKernelTest extends KernelTestBase {

  protected static $modules = ['system', 'user', 'field', 'text', 'filter', 'options', 'link', 'node', 'block', 'path_alias', 'file', 'image', 'dc_usergroups'];

  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('path_alias');
    $this->installEntitySchema('node');
    $this->installEntitySchema('file');
    $this->installSchema('file', ['file_usage']);
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['system', 'node', 'filter', 'dc_usergroups']);
    $this->container->get('theme_installer')->install(['dc_theme']);
    $this->config('system.theme')->set('default', 'dc_theme')->save();
    $this->container->get('theme.manager')->setActiveTheme($this->container->get('theme.initialization')->initTheme('dc_theme'));
    \Drupal\user\Entity\Role::load('anonymous')?->grantPermissions(['access content'])->save();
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

  private function page(array $query = []): string {
    $request = Request::create('/usergroups', 'GET', $query);
    $request->setSession(new \Symfony\Component\HttpFoundation\Session\Session(new \Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage()));
    $this->container->get('request_stack')->push($request);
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

  public function testGridIsDefaultAndListViewIsSelectable(): void {
    $this->group('Alpha', 'de', 'active', [['uri' => 'https://example.org/a', 'title' => 'A']]);
    $grid = $this->page();
    $this->assertStringContainsString('usergroups__items--raster', $grid);
    $this->assertStringNotContainsString('usergroups__items--liste', $grid);
    $this->assertMatchesRegularExpression('~topic-tabs__tab is-active"[^>]*>Raster~', $grid);
    $list = $this->page(['ansicht' => 'liste']);
    $this->assertStringContainsString('usergroups__items--liste', $list);
    $this->assertMatchesRegularExpression('~topic-tabs__tab is-active"[^>]*>Liste~', $list);
    $this->assertStringContainsString('/usergroups?ansicht=liste', $grid, 'Umschalter ist ein normaler Link.');
    $odd = $this->page(['ansicht' => '<script>']);
    $this->assertStringContainsString('usergroups__items--raster', $odd, 'Unbekannte Ansicht fällt auf das Raster zurück.');
    $this->assertStringNotContainsString('<script>', $odd);
  }

  public function testCardWithoutLogoShowsInitials(): void {
    $this->group('Bodensee / Konstanz', 'de', 'active', [['uri' => 'https://example.org/b', 'title' => 'B']]);
    $this->group('Berlin', 'de', 'active', [['uri' => 'https://example.org/c', 'title' => 'C']]);
    $this->group('Drupal Usergroup Köln', 'de', 'active', [['uri' => 'https://example.org/k', 'title' => 'K']]);
    $html = $this->page();
    $this->assertStringContainsString('<span>BK</span>', $html);
    $this->assertStringContainsString('<span>BE</span>', $html);
    $this->assertStringContainsString('<span>KÖ</span>', $html, 'Füllwörter zählen nicht.');
    $this->assertStringNotContainsString('<img', $html);
  }

  public function testCardWithLogoUsesLocalImageStyleUrl(): void {
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
    $dir = 'public://usergroups';
    \Drupal::service('file_system')->prepareDirectory($dir, 1);
    $uri = \Drupal::service('file_system')->saveData($png, $dir . '/logo.png');
    $file = File::create(['uri' => $uri, 'status' => 1, 'uid' => 0]);
    $file->save();
    $node = $this->group('Mit Logo', 'de', 'active', [['uri' => 'https://example.org/l', 'title' => 'L']]);
    $node->set('field_ug_logo', ['target_id' => $file->id()])->save();
    $this->group('Ohne', 'de', 'active', [['uri' => 'https://example.org/o', 'title' => 'O']]);
    $html = $this->page();
    $this->assertMatchesRegularExpression('~<img src="/[^"]*styles/usergroup_logo/public/usergroups/logo\.png[^"]*" alt=""~', $html);
    $this->assertDoesNotMatchRegularExpression('~<img src="https?://~', $html, 'Logos kommen nie von fremden Servern.');
    $this->assertSame(1, substr_count($html, '<img'), 'Nur die Gruppe mit Logo hat ein Bild.');
    $this->assertStringContainsString('<span>OH</span>', $html);
  }

  public function testLogoFieldIsRestrictedToSafeImageTypes(): void {
    $field = \Drupal\field\Entity\FieldConfig::loadByName('node', 'usergroup', 'field_ug_logo');
    $this->assertNotNull($field);
    $ext = explode(' ', $field->getSetting('file_extensions'));
    sort($ext);
    $this->assertSame(['jpeg', 'jpg', 'png', 'webp'], $ext, 'Kein SVG: eingebettete Skripte wären ein Risiko.');
    $this->assertSame('512 KB', $field->getSetting('max_filesize'));
  }

  public function testUpdateAddsLogoFieldToExistingSite(): void {
    $this->container->get('module_handler')->loadInclude('dc_usergroups', 'install');
    \Drupal\field\Entity\FieldConfig::loadByName('node', 'usergroup', 'field_ug_logo')->delete();
    \Drupal\image\Entity\ImageStyle::load('usergroup_logo')->delete();
    \Drupal\Core\Entity\Entity\EntityFormDisplay::load('node.usergroup.default')->removeComponent('field_ug_logo')->save();
    dc_usergroups_update_10001();
    $this->assertNotNull(\Drupal\field\Entity\FieldConfig::loadByName('node', 'usergroup', 'field_ug_logo'));
    $this->assertNotNull(\Drupal\image\Entity\ImageStyle::load('usergroup_logo'));
    $this->assertNotNull(\Drupal\Core\Entity\Entity\EntityFormDisplay::load('node.usergroup.default')->getComponent('field_ug_logo'));
    dc_usergroups_update_10001();
  }

  public function testIntroExplainsGroupsAndHowToGetListed(): void {
    $html = $this->page();
    foreach (['Gruppe in deiner Nähe', 'Drupical', 'Fachgruppen', 'Kontaktseite', 'besten Weg'] as $needle) {
      $this->assertStringContainsString($needle, $html);
    }
    $this->assertMatchesRegularExpression('~<a href="https://www\.drupical\.com/"[^>]*noopener~', $html, 'Externer Link mit noopener.');
    $this->assertStringContainsString('href="/kontakt"', $html);
  }

  public function testUpdateRemovesBrokenWebsiteLinkAndKeepsOthers(): void {
    $this->container->get('module_handler')->loadInclude('dc_usergroups', 'install');
    $node = $this->group('Rostock', 'de', 'dormant', [
      ['uri' => 'http://drupal-mv.de/', 'title' => 'Webseite'],
      ['uri' => 'https://groups.drupal.org/rostock', 'title' => 'groups.drupal.org'],
    ]);
    $this->assertSame('Verweise auf drupal-mv.de entfernt: 1.', dc_usergroups_update_10002());
    $links = Node::load($node->id())->get('field_ug_links')->getValue();
    $this->assertCount(1, $links);
    $this->assertSame('https://groups.drupal.org/rostock', $links[0]['uri']);
    $this->assertSame('Verweise auf drupal-mv.de entfernt: 0.', dc_usergroups_update_10002(), 'Wiederholbar.');
    $this->assertStringNotContainsString('drupal-mv.de', (string) file_get_contents(\Drupal::service('extension.list.module')->getPath('dc_usergroups') . '/data/usergroups.yml'));
  }

}
