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
    $html = (string) $this->container->get('renderer')->renderRoot($controller->overview());
    $this->assertStringContainsString('Autobiograf', $html);
    $this->assertStringContainsString('badge--type-1', $html);
    $this->assertStringContainsString('badge--type-3', $html);
    $detail = (string) $this->container->get('renderer')->renderRoot($controller->detail('modulautor'));
    $this->assertStringContainsString('Moderation', $detail);
    $this->expectException(\Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class);
    $controller->detail('nope');
  }

}
