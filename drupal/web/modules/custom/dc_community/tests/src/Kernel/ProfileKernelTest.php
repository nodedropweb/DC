<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_community\Kernel;

use Drupal\comment\Entity\Comment;
use Drupal\comment\Entity\CommentType;
use Drupal\comment\Plugin\Field\FieldType\CommentItemInterface;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel-Test: Profilseite zeigt Reputation, Badges und freiwillige Angaben.
 *
 */

#[Group('dc_community')]
#[RunTestsInSeparateProcesses]
final class ProfileKernelTest extends KernelTestBase {

  protected static $modules = [
    'system', 'user', 'field', 'text', 'filter', 'node', 'comment', 'block', 'path_alias', 'link', 'options',
    'votingapi', 'dc_community', 'dc_profile',
  ];

  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('path_alias');
    $this->installEntitySchema('node');
    $this->installEntitySchema('comment');
    $this->installEntitySchema('vote');
    $this->installEntitySchema('vote_result');
    $this->installSchema('comment', ['comment_entity_statistics']);
    $this->installSchema('node', ['node_access']);
    $this->installSchema('dc_community', ['dc_badge_award']);
    $this->installSchema('user', ['users_data']);
    $this->installConfig(['system', 'node', 'comment', 'votingapi', 'dc_community', 'dc_profile']);
    // Kernel-Tests führen hook_install nicht aus; Anzeige-Setup explizit laden.
    $this->container->get('module_handler')->loadInclude('dc_profile', 'install');
    dc_profile_install();
    $this->container->get('theme_installer')->install(['dc_theme']);
    $this->config('system.theme')->set('default', 'dc_theme')->save();
    $this->container->get('theme.manager')->setActiveTheme($this->container->get('theme.initialization')->initTheme('dc_theme'));

    NodeType::create(['type' => 'question', 'name' => 'Frage'])->save();
    CommentType::create(['id' => 'answer', 'label' => 'Antwort', 'target_entity_type_id' => 'node'])->save();
    FieldStorageConfig::create(['field_name' => 'comments', 'entity_type' => 'node', 'type' => 'comment', 'settings' => ['comment_type' => 'answer']])->save();
    FieldConfig::create(['field_name' => 'comments', 'entity_type' => 'node', 'bundle' => 'question', 'label' => 'A',
      'default_value' => [['status' => \Drupal\comment\CommentingStatus::Open->value]]])->save();
    User::create(['name' => 'anon', 'status' => 0])->save();
  }

  private function profile(User $user): string {
    $build = $this->container->get('entity_type.manager')->getViewBuilder('user')->view($user);
    return (string) $this->container->get('renderer')->renderRoot($build);
  }

  public function testProfileShowsRoleCompanySocialAndRel(): void {
    $user = User::create([
      'name' => 'dev', 'status' => 1,
      'field_dc_role' => 'developer',
      'field_dc_company' => ['uri' => 'https://example.com', 'title' => 'Beispiel GmbH'],
      'field_dc_social' => [['uri' => 'https://mastodon.example/@dev', 'title' => 'Mastodon']],
    ]);
    $user->save();
    $html = $this->profile($user);
    $this->assertStringContainsString('Entwickler', $html);
    $this->assertStringContainsString('Beispiel GmbH', $html);
    $this->assertStringContainsString('Mastodon', $html);
    $this->assertStringContainsString('nofollow', $html);
  }

  public function testOwnProfileLinksToDrupalOrgFormButOthersDoNot(): void {
    $owner = User::create(['name' => 'owner', 'status' => 1]);
    $owner->save();
    $other = User::create(['name' => 'other', 'status' => 1]);
    $other->save();
    $url = '/user/' . $owner->id() . '/drupal-org';
    $this->container->get('current_user')->setAccount($owner);
    $this->assertStringContainsString($url, $this->profile($owner));
    $this->container->get('current_user')->setAccount($other);
    $this->assertStringNotContainsString($url, $this->profile($owner));
    $this->container->get('current_user')->setAccount(User::getAnonymousUser());
    $this->assertStringNotContainsString($url, $this->profile($owner));
  }

  public function testAccountMenuLinkLeadsToOwnDrupalOrgForm(): void {
    $owner = User::create(['name' => 'menu', 'status' => 1]);
    $owner->save();
    $this->container->get('current_user')->setAccount($owner);
    $this->container->get('router.builder')->rebuild();
    $link = $this->container->get('plugin.manager.menu.link')->getDefinition('dc_community.account_drupalorg');
    $this->assertSame('account', $link['menu_name']);
    $response = \Drupal\dc_community\Controller\DrupalOrgOwnController::create($this->container)->go();
    $this->assertStringEndsWith('/user/' . $owner->id() . '/drupal-org', $response->getTargetUrl());
  }

  public function testProfileWithoutOptionalFieldsStillShowsReputation(): void {
    $user = User::create(['name' => 'plain', 'status' => 1]);
    $user->save();
    $html = $this->profile($user);
    $this->assertStringContainsString('reputation-card', $html);
    $this->assertStringContainsString('Noch keine Abzeichen', $html);
    $this->assertStringNotContainsString('Beispiel', $html);
  }

  public function testAnsweringAndAcceptanceRaiseReputationAndAwardBadges(): void {
    $asker = User::create(['name' => 'asker', 'status' => 1]);
    $asker->save();
    $author = User::create(['name' => 'author', 'status' => 1]);
    $author->save();
    $voter = User::create(['name' => 'voter', 'status' => 1]);
    $voter->save();
    $question = Node::create(['type' => 'question', 'title' => 'F', 'uid' => $asker->id()]);
    $question->save();
    $answer = Comment::create(['entity_type' => 'node', 'entity_id' => $question->id(), 'field_name' => 'comments',
      'comment_type' => 'answer', 'uid' => $author->id(), 'status' => 1, 'subject' => 'A']);
    $answer->save();

    $html = $this->profile($author);
    $this->assertStringContainsString('Erste Antwort (Bronze)', $html);
    $this->assertStringNotContainsString('Gelöst! (Bronze)', $html);

    $this->container->get('dc_community.voting')->cast($answer, $voter, 1);
    $this->assertMatchesRegularExpression('/<strong>10<\/strong>/', $this->profile($author), 'Ein Vote allein erhöht die angezeigte Reputation.');
    $this->container->get('dc_community.accepted_answer')->accept($question, $answer, $asker);
    $html = $this->profile($author);
    $this->assertStringContainsString('Gelöst! (Bronze)', $html, 'Abzeichen nach Akzeptierung (Cache wurde invalidiert).');
    $this->assertMatchesRegularExpression('/<strong>25<\/strong>/', $html, '10 (Upvote) + 15 (akzeptiert).');
  }

}
