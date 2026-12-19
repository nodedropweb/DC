<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_community\Kernel;

use Drupal\dc_community\Controller\CardController;
use Drupal\dc_community\Drupalorg\Projects;
use Drupal\KernelTests\KernelTestBase;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Kernel-Test: drupal.org-Angaben, Bestätigung durch die Moderation, Mini-Profil (ADR-0051).
 *
 * @group dc_community
 */
final class ProjectsKernelTest extends KernelTestBase {

  protected static $modules = [
    'system', 'user', 'field', 'text', 'filter', 'node', 'comment', 'block', 'path_alias', 'link', 'options', 'file', 'image',
    'votingapi', 'dc_community', 'dc_profile',
  ];

  private Projects $projects;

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
    $this->installSchema('dc_community', ['dc_badge_award', 'dc_user_project']);
    $this->installConfig(['system', 'node', 'comment', 'votingapi', 'dc_community', 'dc_profile']);
    $this->container->get('module_handler')->loadInclude('dc_profile', 'install');
    dc_profile_install();
    User::create(['name' => 'root', 'status' => 1])->save();
    $this->projects = $this->container->get('dc_community.projects');
  }

  private function user(string $name): User {
    $u = User::create(['name' => $name, 'status' => 1, 'mail' => $name . '@example.invalid']);
    $u->save();
    return $u;
  }

  public function testUrlAndNameValidation(): void {
    $this->assertSame('https://www.drupal.org/project/views', Projects::parseProjectUrl('https://drupal.org/project/views/')['url']);
    $this->assertSame('https://classic.drupal.org/project/dcle', Projects::parseProjectUrl('https://classic.drupal.org/project/dcle')['url']);
    $this->assertNull(Projects::parseProjectUrl('http://classic.drupal.org/project/dcle'));
    $this->assertNull(Projects::parseProjectUrl('https://classic.drupal.org.evil.example/project/dcle'));
    $this->assertNull(Projects::parseProjectUrl('http://www.drupal.org/project/views'));
    $this->assertNull(Projects::parseProjectUrl('https://evil.example/project/views'));
    $this->assertNull(Projects::parseProjectUrl('https://www.drupal.org.evil.example/project/views'));
    $this->assertNull(Projects::parseProjectUrl('https://x@www.drupal.org/project/views'));
    $this->assertNull(Projects::parseProjectUrl('https://www.drupal.org/project/views/issues'));
    $this->assertNull(Projects::parseProjectUrl('javascript:alert(1)'));
    $this->assertTrue(Projects::validUsername('Maria Muster-1'));
    $this->assertFalse(Projects::validUsername('<script>'));
    $this->assertFalse(Projects::validUsername(''));
    $this->assertSame('https://www.drupal.org/u/maria-muster', Projects::profileUrl('Maria Muster'));
  }

  public function testProjectsNeedVerificationBeforeBadges(): void {
    $u = $this->user('maria');
    $uid = (int) $u->id();
    $badges = $this->container->get('dc_community.badges');
    $this->assertNull($this->projects->add($uid, 'https://www.drupal.org/project/mymodule', 'module', 'maintainer'));
    $this->assertNotNull($this->projects->add($uid, 'https://www.drupal.org/project/mymodule', 'module', 'maintainer'), 'doppelt');
    $this->assertNotNull($this->projects->add($uid, 'https://classic.drupal.org/project/mymodule', 'module', 'maintainer'), 'gleiches Projekt unter anderer Adresse');
    $this->assertNotNull($this->projects->add($uid, 'https://example.com/x', 'module', 'maintainer'));
    $this->assertNull($this->projects->add($uid, 'https://www.drupal.org/project/mytheme', 'theme', 'maintainer'));
    $this->assertNull($this->projects->add($uid, 'https://www.drupal.org/project/helped', 'module', 'contributor'));
    $this->assertArrayNotHasKey('modulautor', $badges->awardedMap($uid), 'ohne Bestätigung nichts');
    $this->assertCount(3, $this->projects->queue());
    $ids = array_column($this->projects->queue(), 'id', 'title');
    $this->projects->verify((int) $ids['helped']);
    $map = $badges->awardedMap($uid);
    $this->assertArrayHasKey('contributor', $map);
    $this->assertArrayNotHasKey('modulautor', $map, 'Mitwirkende sind keine Modulautoren');
    $this->projects->verify((int) $ids['mymodule']);
    $this->assertArrayHasKey('modulautor', $badges->awardedMap($uid));
    $this->assertArrayNotHasKey('themeautor', $badges->awardedMap($uid));
    $this->projects->verify((int) $ids['mytheme']);
    $this->assertArrayHasKey('themeautor', $badges->awardedMap($uid));
    $this->assertCount(0, $this->projects->queue());
  }

  public function testLimitAndRemoveAreScopedToOwner(): void {
    $a = (int) $this->user('a1')->id();
    $b = (int) $this->user('b1')->id();
    for ($i = 0; $i < Projects::MAX; $i++) {
      $this->assertNull($this->projects->add($a, 'https://www.drupal.org/project/p' . $i, 'other', 'contributor'));
    }
    $this->assertNotNull($this->projects->add($a, 'https://www.drupal.org/project/zu_viel', 'other', 'contributor'));
    $id = (int) $this->projects->list($a)[0]['id'];
    $this->projects->remove($b, $id);
    $this->assertCount(Projects::MAX, $this->projects->list($a), 'fremde Löschung wirkt nicht');
    $this->projects->remove($a, $id);
    $this->assertCount(Projects::MAX - 1, $this->projects->list($a));
  }

  public function testHiddenBadgesAreOnlyHiddenFromPublicView(): void {
    $uid = (int) $this->user('hide')->id();
    $badges = $this->container->get('dc_community.badges');
    $badges->award($uid, 'tester', TRUE);
    $badges->award($uid, 'uebersetzer', TRUE);
    $badges->setHidden($uid, ['tester', 'unbekannt']);
    $this->assertSame(['tester'], $badges->hiddenFor($uid));
    $this->assertNotContains('tester', array_column($badges->forUser($uid), 'id'));
    $this->assertContains('uebersetzer', array_column($badges->forUser($uid), 'id'));
    $this->assertContains('tester', array_column($badges->forUser($uid, FALSE), 'id'), 'Eigentümer sieht alles');
  }

  public function testCardShowsPublicDataOnlyAndRejectsBlockedAccounts(): void {
    $user = $this->user('Karla');
    $uid = (int) $user->id();
    $this->container->get('theme_installer')->install(['dc_theme']);
    $this->config('system.theme')->set('default', 'dc_theme')->save();
    $this->container->get('theme.manager')->setActiveTheme($this->container->get('theme.initialization')->initTheme('dc_theme'));
    $badges = $this->container->get('dc_community.badges');
    $badges->award($uid, 'modulautor', TRUE);
    $badges->award($uid, 'tester', TRUE);
    $badges->setHidden($uid, ['tester']);
    $this->projects->setUsername($uid, 'Karla K');
    $controller = CardController::create($this->container);
    $html = (string) $controller->card($user)->getContent();
    $this->assertStringContainsString('Karla', $html);
    $this->assertStringContainsString('Modulautor (Silber)', $html);
    $this->assertStringNotContainsString('Tester', $html, 'ausgeblendetes Abzeichen fehlt');
    $this->assertStringContainsString('https://www.drupal.org/u/karla-k', $html);
    $this->assertStringNotContainsString('karla@', $html);
    $this->assertStringNotContainsString('example.invalid', $html);
    $user->block()->save();
    $this->expectException(NotFoundHttpException::class);
    $controller->card($user);
  }

  public function testUsernameLinksCarryCardAddressOnlyWithPermission(): void {
    $role = Role::create(['id' => 'reader', 'label' => 'Leser']);
    $role->grantPermission('access user profiles')->save();
    $viewer = $this->user('viewer');
    $viewer->addRole('reader');
    $viewer->save();
    $target = $this->user('Zielperson');
    $this->container->get('current_user')->setAccount($viewer);
    $render = static function () use ($target): string { $b = ['#theme' => 'username', '#account' => $target]; return (string) \Drupal::service('renderer')->renderRoot($b); };
    $html = $render();
    $this->assertStringContainsString('data-dc-card="' . $target->id() . '"', $html);
    $this->assertStringContainsString('/dc/karte/' . $target->id(), $html);
    $this->container->get('current_user')->setAccount(User::getAnonymousUser());
    $this->assertStringNotContainsString('data-dc-card', $render());
  }

  public function testProfileBlockAndDataExportAndAccountDeletion(): void {
    $user = $this->user('exp');
    $uid = (int) $user->id();
    $this->projects->setUsername($uid, 'exp');
    $this->projects->add($uid, 'https://www.drupal.org/project/exp_mod', 'module', 'maintainer');
    $data = $this->container->get(\Drupal\dc_community\UserDataExporter::class)->export($uid);
    $this->assertSame('exp', $data['drupalorg']['drupalorg_benutzername']);
    $this->assertSame('https://www.drupal.org/project/exp_mod', $data['drupalorg']['projekte'][0]['adresse']);
    $this->assertFalse($data['drupalorg']['projekte'][0]['bestaetigt']);
    $user->delete();
    $this->assertSame([], $this->projects->list($uid));
  }

}
