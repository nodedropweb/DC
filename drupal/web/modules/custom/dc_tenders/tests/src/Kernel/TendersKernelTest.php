<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_tenders\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\dc_tenders\Hook\TenderHooks;
use Drupal\dc_tenders\Controller\TendersController;
use Drupal\field\Entity\FieldConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel-Test: Ausschreibungen (Inhaltstyp, Liste, Block, Kontaktschutz, Formularprüfung).
 *
 */

#[Group('dc_tenders')]
#[RunTestsInSeparateProcesses]
final class TendersKernelTest extends KernelTestBase {

  protected static $modules = ['system', 'user', 'field', 'text', 'filter', 'options', 'node', 'block', 'path_alias', 'dc_tenders'];

  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('path_alias');
    $this->installEntitySchema('node');
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['system', 'node', 'filter', 'dc_tenders']);
    $this->container->get('theme_installer')->install(['dc_theme']);
    $this->config('system.theme')->set('default', 'dc_theme')->save();
    $this->container->get('theme.manager')->setActiveTheme($this->container->get('theme.initialization')->initTheme('dc_theme'));
    $this->container->get('router.builder')->rebuild();
    $this->container->get('module_handler')->loadInclude('dc_tenders', 'install');
    Role::create(['id' => 'anonymous', 'label' => 'anon'])->save();
    Role::create(['id' => 'authenticated', 'label' => 'auth'])->save();
    \Drupal\user\Entity\Role::load('anonymous')?->grantPermissions(['access content'])->save();
    \Drupal\user\Entity\Role::load('authenticated')?->grantPermissions(['access content'])->save();
    User::create(['name' => 'anon', 'status' => 0])->save();
  }

  private function tender(string $title, array $values = []): Node {
    $node = Node::create($values + [
      'type' => 'tender', 'title' => $title, 'status' => 1,
      'field_tender_kind' => 'migration', 'field_tender_from' => '9',
      'field_tender_stack' => 'PHP 7.4, MariaDB, Apache', 'field_tender_host' => 'Strato',
      'field_tender_ssh' => 'no', 'field_tender_panel' => 'plesk',
      'field_tender_budget' => 'Festpreis bis 4.000 €', 'field_tender_contact' => 'mail@example.org',
      'field_tender_state' => 'open',
    ]);
    $node->save();
    return $node;
  }

  private function login(string $kind): void {
    if ($kind === 'member') {
      $user = User::create(['name' => 'member', 'status' => 1]);
      $user->save();
      $this->container->get('current_user')->setAccount($user);
    }
    else {
      $this->container->get('current_user')->setAccount(User::getAnonymousUser());
    }
  }

  private function html(array $build): string {
    return (string) $this->container->get('renderer')->renderRoot($build);
  }

  private function page(array $query = []): string {
    $request = Request::create('/ausschreibungen', 'GET', $query);
    $request->setSession(new Session(new MockArraySessionStorage()));
    $this->container->get('request_stack')->push($request);
    return $this->html(TendersController::create($this->container)->page());
  }

  public function testContentTypeHasAllFieldsWithRequiredFlags(): void {
    $expect = ['kind' => TRUE, 'from' => FALSE, 'body' => TRUE, 'stack' => TRUE, 'host' => TRUE, 'ssh' => TRUE, 'panel' => TRUE, 'budget' => TRUE, 'contact' => TRUE, 'state' => TRUE];
    foreach ($expect as $key => $required) {
      $field = FieldConfig::loadByName('node', 'tender', 'field_tender_' . $key);
      $this->assertNotNull($field, $key);
      $this->assertSame($required, $field->isRequired(), $key);
    }
    $from = $this->container->get('entity_field.manager')->getFieldStorageDefinitions('node')['field_tender_from']->getSetting('allowed_values');
    $this->assertSame(['7', '8', '9', '10', '11'], array_map('strval', array_keys($from)));
    $panel = $this->container->get('entity_field.manager')->getFieldStorageDefinitions('node')['field_tender_panel']->getSetting('allowed_values');
    $this->assertArrayHasKey('plesk', $panel);
    $this->assertArrayHasKey('cpanel', $panel);
  }

  public function testListShowsOnlyPublishedOpenNewestFirstWithDetails(): void {
    $this->tender('Alt', ['created' => 1000]);
    $this->tender('Neu', ['created' => 2000, 'field_tender_from' => '7']);
    $this->tender('Vergeben', ['field_tender_state' => 'closed']);
    $this->tender('Entwurf', ['status' => 0]);
    $this->login('anon');
    $html = $this->page();
    $this->assertStringContainsString('Neu', $html);
    $this->assertStringContainsString('Alt', $html);
    $this->assertStringNotContainsString('Vergeben', $html);
    $this->assertStringNotContainsString('Entwurf', $html);
    $this->assertLessThan(strpos($html, 'Alt'), strpos($html, 'Neu'), 'Neueste zuerst.');
    $this->assertStringContainsString('Drupal 7 → 12+', $html);
    $this->assertStringContainsString('Festpreis bis 4.000 €', $html);
    $this->assertStringContainsString('Strato', $html);
    $this->assertStringContainsString('Migration auf Drupal 12 oder neuer', $html);
    $this->assertStringNotContainsString('mail@example.org', $html, 'Kontaktangaben stehen nie in der Liste.');
  }

  public function testNonMigrationShowsNoSourceVersion(): void {
    $this->tender('Neubau', ['field_tender_kind' => 'build', 'field_tender_from' => '9']);
    $this->login('anon');
    $html = $this->page();
    $this->assertStringContainsString('Neu bauen oder erweitern', $html);
    $this->assertStringNotContainsString('→ 12+', $html);
  }

  public function testContactIsHiddenFromAnonymousAndShownToMembersWithPermission(): void {
    \Drupal\user\Entity\Role::load('authenticated')?->grantPermissions(['view tender contact'])->save();
    $node = $this->tender('Mit Kontakt');
    $view = fn () => $this->html($this->container->get('entity_type.manager')->getViewBuilder('node')->view($node, 'full'));
    $this->login('anon');
    $anon = $view();
    $this->assertStringNotContainsString('mail@example.org', $anon);
    $this->assertStringContainsString('PHP 7.4', $anon, 'Der übrige Inhalt ist öffentlich.');
    $this->login('member');
    $this->assertStringContainsString('mail@example.org', $view());
  }

  public function testBlockShowsFiveNewestAndCreateLinkDependsOnPermission(): void {
    for ($i = 1; $i <= 7; $i++) {
      $this->tender("Projekt $i", ['created' => 1000 + $i]);
    }
    $manager = $this->container->get('plugin.manager.block');
    $this->login('anon');
    $html = $this->html($manager->createInstance('dc_tenders_open')->build());
    $this->assertStringContainsString('Projekt 7', $html);
    $this->assertStringContainsString('Projekt 3', $html);
    $this->assertStringNotContainsString('Projekt 2', $html, 'Nur die fünf neuesten.');
    $this->assertStringContainsString('Anmelden und ausschreiben', $html);
    $this->assertStringContainsString('Alle Ausschreibungen', $html);
    $this->assertStringNotContainsString('Hoster:', $html, 'Kompakte Karte.');
    \Drupal\user\Entity\Role::load('authenticated')?->grantPermissions(['create tender content'])->save();
    $this->login('member');
    $this->assertStringContainsString('Ausschreibung einstellen', $this->html($manager->createInstance('dc_tenders_open')->build()));
  }

  public function testEmptyBlockAndPageShowHint(): void {
    $this->login('anon');
    $this->assertStringContainsString('Gerade keine offene Ausschreibung', $this->html($this->container->get('plugin.manager.block')->createInstance('dc_tenders_open')->build()));
    $this->assertStringContainsString('Gerade gibt es keine offene Ausschreibung', $this->page());
  }

  public function testMigrationRequiresSourceVersion(): void {
    $form = [];
    $check = function (array $values): array {
      $state = new FormState();
      foreach ($values as $k => $v) {
        $state->setValue($k, $v);
      }
      $form = [];
      TenderHooks::validateMigrationSource($form, $state);
      return array_keys($state->getErrors());
    };
    $this->assertSame(['field_tender_from'], $check(['field_tender_kind' => 'migration', 'field_tender_from' => '']));
    $this->assertSame(['field_tender_from'], $check(['field_tender_kind' => [['value' => 'migration']], 'field_tender_from' => [['value' => '']]]));
    $this->assertSame([], $check(['field_tender_kind' => 'migration', 'field_tender_from' => '10']));
    $this->assertSame([], $check(['field_tender_kind' => 'build', 'field_tender_from' => '']));
  }

  public function testInstallPlacesBlockOnceInRightRegionAndGrantsPermissions(): void {
    $this->assertTrue(dc_tenders_place_block());
    $this->assertFalse(dc_tenders_place_block(), 'Zweiter Lauf legt nichts an.');
    $block = \Drupal\block\Entity\Block::load('dc_theme_open_tenders');
    $this->assertSame('sidebar_second', $block->getRegion());
    $this->assertSame('dc_tenders_open', $block->getPluginId());
    dc_tenders_grant_permissions();
    $role = Role::load('authenticated');
    foreach (['create tender content', 'edit own tender content', 'delete own tender content', 'view tender contact'] as $perm) {
      $this->assertTrue($role->hasPermission($perm), $perm);
    }
    $this->assertFalse(Role::load('anonymous')->hasPermission('create tender content'));
  }

}
