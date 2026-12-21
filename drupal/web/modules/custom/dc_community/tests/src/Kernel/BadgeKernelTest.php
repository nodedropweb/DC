<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_community\Kernel;

use Drupal\comment\Entity\Comment;
use Drupal\comment\Entity\CommentType;
use Drupal\comment\Plugin\Field\FieldType\CommentItemInterface;
use Drupal\dc_community\Badge\BadgeCatalog;
use Drupal\dc_community\Badge\BadgeEngine;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel-Test: Abzeichen nach Discourse-Vorbild (ADR-0051).
 *
 */

#[Group('dc_community')]
#[RunTestsInSeparateProcesses]
final class BadgeKernelTest extends KernelTestBase {

  protected static $modules = [
    'system', 'user', 'field', 'text', 'filter', 'node', 'comment', 'block', 'path_alias', 'link', 'options', 'file', 'image',
    'votingapi', 'dc_community', 'dc_profile',
  ];

  private BadgeEngine $engine;

  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('file');
    $this->installEntitySchema('path_alias');
    $this->installEntitySchema('node');
    $this->installEntitySchema('comment');
    $this->installEntitySchema('vote');
    $this->installEntitySchema('vote_result');
    $this->installSchema('comment', ['comment_entity_statistics']);
    $this->installSchema('node', ['node_access']);
    $this->installSchema('file', ['file_usage']);
    $this->installSchema('user', ['users_data']);
    $this->installSchema('dc_community', ['dc_badge_award']);
    $this->installConfig(['system', 'node', 'comment', 'votingapi', 'dc_community', 'dc_profile']);
    $this->container->get('module_handler')->loadInclude('dc_profile', 'install');
    dc_profile_install();
    NodeType::create(['type' => 'question', 'name' => 'Frage'])->save();
    CommentType::create(['id' => 'answer', 'label' => 'Antwort', 'target_entity_type_id' => 'node'])->save();
    FieldStorageConfig::create(['field_name' => 'comments', 'entity_type' => 'node', 'type' => 'comment', 'settings' => ['comment_type' => 'answer']])->save();
    FieldConfig::create(['field_name' => 'comments', 'entity_type' => 'node', 'bundle' => 'question', 'label' => 'A',
      'default_value' => [['status' => \Drupal\comment\CommentingStatus::Open->value]]])->save();
    User::create(['name' => 'anon', 'status' => 0])->save();
    $this->engine = $this->container->get('dc_community.badges');
  }

  /**
   * Nach der Rückfrage kommt das Formular aus dem Cache: Dienste müssen wieder da sein.
   */
  public function testFormsSurviveSerialization(): void {
    foreach ([\Drupal\dc_community\Form\BadgeGrantForm::class, \Drupal\dc_community\Form\BadgeEditForm::class] as $class) {
      $copy = unserialize(serialize($class::create($this->container)));
      foreach ((new \ReflectionClass($class))->getProperties() as $property) {
        if ($property->class === $class && !$property->isStatic()) {
          $this->assertTrue($property->isInitialized($copy), $class . '::$' . $property->name);
        }
      }
    }
  }

  private function user(string $name): User {
    $user = User::create(['name' => $name, 'status' => 1, 'mail' => $name . '@example.invalid']);
    $user->save();
    return $user;
  }

  private function answer(User $author, User $asker): Comment {
    $node = Node::create(['type' => 'question', 'title' => 'F ' . $asker->id(), 'uid' => $asker->id(), 'status' => 1]);
    $node->save();
    $comment = Comment::create(['comment_type' => 'answer', 'entity_type' => 'node', 'entity_id' => $node->id(), 'field_name' => 'comments',
      'uid' => $author->id(), 'status' => 1, 'subject' => 'A']);
    $comment->save();
    return $comment;
  }

  public function testCatalogIsConsistentAndEveryBadgeHasArtwork(): void {
    $dir = $this->container->get('extension.list.module')->getPath('dc_community') . '/badges/art/';
    foreach (BadgeCatalog::all() as $id => $def) {
      $this->assertFileExists($dir . $id . '.svg', $id);
      $this->assertContains($def['type'], [1, 2, 3], $id);
      $this->assertArrayHasKey($def['group'], BadgeCatalog::GROUPS, $id);
      if ($def['kind'] === 'rule') {
        $this->assertNotEmpty($def['rule'], $id);
        foreach ($def['rule'] as [$metric, $min]) {
          $this->assertContains($metric, BadgeCatalog::METRICS, "$id: $metric");
        }
      }
    }
    // Mindestens die geforderten Gruppen und Stufen sind vorhanden.
    $this->assertGreaterThanOrEqual(30, count(BadgeCatalog::all()));
    $types = array_unique(array_column(BadgeCatalog::all(), 'type'));
    sort($types);
    $this->assertSame([1, 2, 3], $types);
  }

  public function testAnsweringAwardsFirstAnswerOnceAndAskerGetsNothingForIt(): void {
    $helper = $this->user('helper');
    $asker = $this->user('asker');
    $this->answer($helper, $asker);
    $mine = $this->engine->awardedMap((int) $helper->id());
    $this->assertArrayHasKey('erste_antwort', $mine);
    $this->assertArrayHasKey('anwaerter', $mine);
    $this->assertArrayNotHasKey('erste_antwort', $this->engine->awardedMap((int) $asker->id()));
    $this->assertArrayHasKey('erste_frage', $this->engine->awardedMap((int) $asker->id()));
    // Zweiter Durchlauf vergibt nichts doppelt.
    $this->assertSame([], $this->engine->evaluate((int) $helper->id()));
    $this->assertSame(1, $this->engine->counts()['erste_antwort']);
  }

  public function testManualAwardRevokeAndExport(): void {
    $user = $this->user('autor');
    $uid = (int) $user->id();
    $this->assertTrue($this->engine->award($uid, 'modulautor', TRUE));
    $this->assertFalse($this->engine->award($uid, 'modulautor', TRUE), 'nur einmal');
    $this->assertFalse($this->engine->award($uid, 'gibt_es_nicht', TRUE));
    $export = $this->engine->exportForUser($uid);
    $this->assertSame('modulautor', $export[0]['abzeichen']);
    $this->assertTrue($export[0]['von_der_moderation']);
    $titles = array_column($this->engine->forUser($uid), 'id');
    $this->assertContains('modulautor', $titles);
    $this->assertTrue($this->engine->revoke($uid, 'modulautor'));
    $this->assertNotContains('modulautor', array_column($this->engine->forUser($uid), 'id'));
  }

  public function testDeletingAccountRemovesItsBadgesAndExporterListsThem(): void {
    $user = $this->user('weg');
    $uid = (int) $user->id();
    $this->engine->award($uid, 'tester', TRUE);
    $data = $this->container->get(\Drupal\dc_community\UserDataExporter::class)->export($uid);
    $this->assertNotEmpty($data['abzeichen']);
    $user->delete();
    $this->assertSame([], $this->engine->awardedMap($uid));
  }

  public function testDisabledBadgeIsNotAwardedOrShownAndCanBeRenamed(): void {
    $this->config('dc_community.badges')->set('badges', ['erste_antwort' => ['enabled' => FALSE], 'berater' => ['label' => 'Ratgeber:in', 'enabled' => TRUE]])->save();
    $helper = $this->user('helper2');
    $this->answer($helper, $this->user('asker2'));
    $this->assertArrayNotHasKey('erste_antwort', $this->engine->awardedMap((int) $helper->id()));
    $this->assertSame('Ratgeber:in', $this->engine->definitions()['berater']['label']);
    $this->assertSame('Berater', $this->engine->definitions()['berater']['default_label']);
  }

  public function testCustomImageReplacesArtwork(): void {
    $this->config('dc_community.badges')->set('badges', ['berater' => ['image_uri' => 'public://badges/berater.png']])->save();
    $def = $this->engine->definitions()['berater'];
    $this->assertTrue($def['custom_image']);
    $this->assertStringContainsString('badges/berater.png', $def['image']);
    $this->assertStringNotContainsString('.svg', $def['image']);
    $this->assertStringContainsString('badges/art/anwaerter.svg', $this->engine->definitions()['anwaerter']['image']);
  }

  public function testOverviewAndDetailPagesRenderForAnonymous(): void {
    $this->container->get('theme_installer')->install(['dc_theme']);
    $this->config('system.theme')->set('default', 'dc_theme')->save();
    $this->container->get('theme.manager')->setActiveTheme($this->container->get('theme.initialization')->initTheme('dc_theme'));
    $controller = \Drupal\dc_community\Controller\BadgesController::create($this->container);
    $build = $controller->overview();
    $html = (string) $this->container->get('renderer')->renderRoot($build);
    $this->assertStringContainsString('Autobiograf', $html);
    $this->assertStringContainsString('badge--type-1', $html);
    $this->assertStringContainsString('badge--type-3', $html);
    $build = $controller->detail('modulautor');
    $detail = (string) $this->container->get('renderer')->renderRoot($build);
    $this->assertStringContainsString('Moderation', $detail);
    $this->expectException(\Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class);
    $controller->detail('nope');
  }

  public function testModerationCanGrantAndRevokeEveryBadgeOfTheCatalog(): void {
    $user = $this->user('alleskoenner');
    $uid = (int) $user->id();
    $bulk = $this->container->get('dc_community.badge_bulk');
    $all = array_keys(BadgeCatalog::all());
    $r = $bulk->apply([$uid], $all, 'grant');
    $this->assertSame(count($all), $r['changed'], 'Auch automatische Abzeichen lassen sich von Hand verleihen.');
    $this->assertEqualsCanonicalizing($all, array_keys($this->engine->awardedMap($uid)));
    $this->assertSame(0, $bulk->apply([$uid], $all, 'grant')['changed'], 'nichts doppelt');
    $this->assertSame(count($all), $bulk->apply([$uid], $all, 'revoke')['changed']);
    $this->assertSame([], $this->engine->awardedMap($uid));
  }

  public function testBulkSearchFiltersByNameRoleAndBadgeAndGrantsManyAtOnce(): void {
    $bulk = $this->container->get('dc_community.badge_bulk');
    \Drupal\user\Entity\Role::create(['id' => 'moderator', 'label' => 'Moderation'])->save();
    $a = $this->user('anna');
    $b = $this->user('berta');
    $c = $this->user('anton');
    $b->addRole('moderator');
    $b->save();
    $blocked = $this->user('antje');
    $blocked->block()->save();
    $this->assertSame(['anna', 'anton'], array_column($bulk->members(['q' => 'an'])['rows'], 'name'));
    // Das gesperrte Konto „anon“ aus setUp() trägt ebenfalls „an“ im Namen.
    $this->assertSame(4, $bulk->members(['q' => 'an', 'status' => 'all'])['total']);
    $this->assertSame(['anon', 'antje'], array_column($bulk->members(['q' => 'an', 'status' => 'blocked'])['rows'], 'name'));
    $this->assertSame(['berta'], array_column($bulk->members(['role' => 'moderator'])['rows'], 'name'));
    $uids = $bulk->matchingUids(['q' => 'an']);
    $this->assertCount(2, $uids);
    $r = $bulk->apply([(int) $a->id(), (int) $b->id(), (int) $blocked->id(), 9999], ['modulautor', 'tester', 'gibt_es_nicht'], 'grant');
    $this->assertSame(4, $r['changed'], 'Gesperrte und unbekannte Konten und Abzeichen werden übersprungen.');
    $this->assertSame(2, $r['members']);
    $with = $bulk->members(['badge' => 'modulautor', 'has' => '1']);
    $this->assertSame(['anna', 'berta'], array_column($with['rows'], 'name'));
    $this->assertSame(['modulautor' => TRUE, 'tester' => TRUE], array_intersect_key($with['rows'][(int) $a->id()]['badges'], ['modulautor' => 1, 'tester' => 1]));
    $without = $bulk->members(['badge' => 'modulautor', 'has' => '0']);
    $this->assertSame(['anton'], array_column($without['rows'], 'name'));
    $this->assertSame(2, $bulk->apply([(int) $a->id(), (int) $b->id()], ['modulautor'], 'revoke')['changed']);
  }

  public function testGrantFormRendersForModerationAndNeedsEitherPermission(): void {
    $form = $this->container->get('form_builder')->getForm(\Drupal\dc_community\Form\BadgeGrantForm::class);
    $this->assertArrayHasKey('members', $form);
    $this->assertArrayHasKey('badges', $form['bulk']);
    $this->assertNotEmpty($form['bulk']['badges']['#options']);
    $routes = $this->container->get('router.route_provider')->getRouteByName('dc_community.badge_grant');
    $this->assertSame('grant badges+administer badges', $routes->getRequirement('_permission'));
  }

  public function testAdminMenuEntriesAndFrontendLinksAppearOnlyForPermittedAccounts(): void {
    $manager = $this->container->get('plugin.manager.menu.link');
    $manager->rebuild();
    $this->assertSame('entity.user.collection', $manager->getDefinition('dc_community.badges_admin')['parent']);
    $this->assertSame('user.admin_index', $manager->getDefinition('dc_community.badges_config')['parent']);
    $this->assertSame('dc_community.badges_admin', $manager->getDefinition('dc_community.badge_grant')['parent']);
    $this->assertSame('dc_community.badges_admin', $manager->getDefinition('dc_community.projects_review')['parent']);
    $titles = function (array $permissions): array {
      $role = \Drupal\user\Entity\Role::create(['id' => 'r' . count($permissions) . random_int(1, 99999), 'label' => 'R']);
      foreach ($permissions as $p) {
        $role->grantPermission($p);
      }
      $role->save();
      $user = $this->user('m' . random_int(1, 99999));
      $user->addRole($role->id());
      $user->save();
      $this->container->get('current_user')->setAccount($user);
      $tree = $this->container->get('menu.link_tree');
      $loaded = $tree->transform($tree->load('account', new \Drupal\Core\Menu\MenuTreeParameters()), [['callable' => 'menu.default_tree_manipulators:checkAccess']]);
      // Die Baumverarbeitung markiert nur; angezeigt werden Einträge mit erlaubtem Zugriff.
      return array_values(array_map(static fn ($e) => $e->link->getPluginId(), array_filter($loaded, static fn ($e) => $e->access && $e->access->isAllowed())));
    };
    $actions = $this->container->get('plugin.manager.menu.local_action')->getDefinitions();
    $this->assertSame(['entity.user.collection'], $actions['dc_community.badges_manage_action']['appears_on']);
    $this->assertSame(['entity.user.collection'], $actions['dc_community.badge_grant_action']['appears_on']);
    // „Verwaltung“ (system.admin) erscheint nur, wenn mindestens ein Unterpunkt erlaubt ist.
    $admin = $titles(['access administration pages', 'administer badges']);
    $this->assertContains('dc_community.account_admin', $admin);
    $this->assertContains('dc_community.account_badges', $admin);
    $mod = $titles(['grant badges']);
    $this->assertContains('dc_community.account_badges', $mod);
    $this->assertNotContains('dc_community.account_admin', $mod);
    $plain = $titles(['access content']);
    $this->assertNotContains('dc_community.account_badges', $plain);
    $this->assertNotContains('dc_community.account_admin', $plain);
  }

  /**
   * „Autobiograf“ hängt allein an „Über mich“.
   */
  public function testProfileCompleteNeedsAboutText(): void {
    $user = \Drupal\user\Entity\User::create([
      'name' => 'schreiber',
      'status' => 1,
      'field_dc_role' => 'developer',
      'field_dc_website' => ['uri' => 'https://example.com'],
    ]);
    $user->save();
    $stats = \Drupal::service('dc_community.badge_stats');
    $method = new \ReflectionMethod($stats, 'profileComplete');
    $this->assertFalse($method->invoke($stats, (int) $user->id()));
    $user->set('field_dc_about', 'Ich baue Seiten mit Drupal.')->save();
    $this->assertTrue($method->invoke($stats, (int) $user->id()));
  }

}


