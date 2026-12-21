<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_media\Kernel;

use Drupal\Core\Routing\RouteMatch;
use Drupal\KernelTests\KernelTestBase;
use Drupal\dc_community\Badge\BadgeEngine;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\dc_media\ForumUploadPolicy;
use Drupal\dc_media\Hook\EditorHooks;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\Routing\Route;

/**
 * Kernel-Test: Wer im Forum Bilder hochladen darf, und dass die Upload-Adresse das erzwingt (ADR-0082).
 */
#[Group('dc_media')]
#[RunTestsInSeparateProcesses]
final class ForumUploadPolicyKernelTest extends KernelTestBase {

  protected static $modules = [
    'system', 'user', 'field', 'text', 'filter', 'node', 'options', 'link', 'comment', 'block', 'path_alias', 'file', 'image',
    'votingapi', 'editor', 'ckeditor5', 'ckeditor5_fullscreen', 'klaro', 'dc_community', 'dc_profile', 'dc_handbook', 'dc_media',
  ];

  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installSchema('dc_community', ['dc_badge_award']);
    User::create(['name' => 'eins', 'status' => 1])->save();
  }

  private function member(string $name, array $permissions = []): User {
    $user = User::create(['name' => $name, 'status' => 1]);
    if ($permissions) {
      Role::create(['id' => $name, 'label' => $name])->save();
      user_role_grant_permissions($name, $permissions);
      $user->addRole($name);
    }
    $user->save();
    return $user;
  }

  private function access(string $editor, User $user): bool {
    $route = new Route('/ckeditor5/upload-image/{editor}');
    $match = new RouteMatch('ckeditor5.upload_image', $route, ['editor' => $editor], ['editor' => $editor]);
    return $this->container->get('dc_media.forum_upload_access')->access($match, $user)->isAllowed();
  }

  public function testNewMemberMayNotUpload(): void {
    $user = $this->member('neu');
    $policy = $this->container->get('dc_media.forum_upload_policy');
    $this->assertFalse($policy->allowed($user));
    $this->assertFalse($this->access('forum_html', $user), 'Die Upload-Adresse des Forums bleibt zu.');
    $this->assertTrue($this->access('news_html', $user), 'Andere Formate werden von dieser Regel nicht berührt.');
  }

  public function testBadgeOpensAndRevokingClosesAgain(): void {
    $user = $this->member('stammi');
    $engine = $this->container->get('dc_community.badges');
    $this->assertInstanceOf(BadgeEngine::class, $engine);
    $this->assertTrue($engine->award((int) $user->id(), ForumUploadPolicy::BADGE, FALSE));
    $this->assertTrue($this->access('forum_html', $user));
    $engine->revoke((int) $user->id(), ForumUploadPolicy::BADGE);
    $this->assertFalse($this->access('forum_html', $user), 'Mit dem Abzeichen endet auch das Recht, ohne Cache-Verzögerung.');
  }

  public function testOtherBadgeIsNotEnough(): void {
    $user = $this->member('anfaenger');
    $this->container->get('dc_community.badges')->award((int) $user->id(), 'anwaerter', FALSE);
    $this->assertFalse($this->access('forum_html', $user));
  }

  public function testPermissionBypassesTheBadge(): void {
    $this->assertTrue($this->access('forum_html', $this->member('mod', [ForumUploadPolicy::PERMISSION])));
  }

  public function testAnonymousNeverUploads(): void {
    $this->assertFalse($this->container->get('dc_media.forum_upload_policy')->allowed(User::getAnonymousUser()));
  }

  public function testHintOnlyForThoseWhoMayNotUpload(): void {
    $new = $this->member('hinweis');
    $form = ['field_question_body' => ['widget' => [0 => []]]];
    // Ohne Abzeichen und ohne Recht erscheint der Hinweis.
    $proxy = $this->createMock(AccountProxyInterface::class);
    $proxy->method('isAnonymous')->willReturn(FALSE);
    $proxy->method('hasPermission')->willReturn(FALSE);
    $proxy->method('id')->willReturn($new->id());
    $hooks = new EditorHooks($this->container->get('dc_media.forum_upload_policy'), $proxy);
    $hooks->questionForm($form);
    $this->assertStringContainsString('Mitglied', (string) $form['field_question_body']['widget'][0]['#description']);
    $this->assertStringContainsString('Bild per Link', (string) $form['field_question_body']['widget'][0]['#description']);
    // Mit Abzeichen kein Hinweis.
    $this->container->get('dc_community.badges')->award((int) $new->id(), ForumUploadPolicy::BADGE, FALSE);
    $form = ['comment_body' => ['widget' => [0 => []]]];
    $hooks->answerForm($form);
    $this->assertArrayNotHasKey('#description', $form['comment_body']['widget'][0]);
  }

  public function testRouteCarriesTheCheck(): void {
    $route = $this->container->get('router.route_provider')->getRouteByName('ckeditor5.upload_image');
    $this->assertSame('TRUE', $route->getRequirement('_dc_media_forum_upload'));
  }

}
