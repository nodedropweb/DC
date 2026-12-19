<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_community\Kernel;

use Drupal\dc_community\Controller\CardController;
use Drupal\dc_community\Drupalorg\Projects;
use Drupal\KernelTests\KernelTestBase;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel-Test: drupal.org-Angaben, Bestätigung durch die Moderation, Mini-Profil (ADR-0051).
 *
 */

#[Group('dc_community')]
#[RunTestsInSeparateProcesses]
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

  public function testChangingKindResetsVerificationAndModeratorCanEditAndRemove(): void {
    $uid = (int) $this->user('vergessen')->id();
    $other = (int) $this->user('fremd')->id();
    $this->projects->add($uid, 'https://www.drupal.org/project/meintheme', 'module', 'maintainer');
    $id = (int) $this->projects->list($uid)[0]['id'];
    $this->projects->verify($id);
    $this->assertTrue((bool) $this->projects->find($id)['verified']);
    $this->assertFalse($this->projects->changeByOwner($other, $id, 'theme', 'maintainer'), 'Fremde dürfen nicht ändern');
    $this->assertFalse($this->projects->changeByOwner($uid, $id, 'module', 'maintainer'), 'ohne Änderung nichts');
    $this->assertFalse($this->projects->changeByOwner($uid, $id, 'unbekannt', 'maintainer'));
    $this->assertTrue($this->projects->changeByOwner($uid, $id, 'theme', 'maintainer'));
    $row = $this->projects->find($id);
    $this->assertSame('theme', $row['kind']);
    $this->assertFalse((bool) $row['verified'], 'Änderung verlangt neue Bestätigung');
    $this->assertTrue($this->projects->changeByModerator($id, 'theme', 'maintainer', TRUE));
    $this->assertTrue((bool) $this->projects->find($id)['verified']);
    $this->assertArrayHasKey('themeautor', $this->container->get('dc_community.badges')->awardedMap($uid));
    $this->assertTrue($this->projects->changeByModerator($id, 'theme', 'contributor', FALSE));
    $this->assertFalse((bool) $this->projects->find($id)['verified']);
    $this->assertCount(1, $this->projects->queue(FALSE));
    $this->projects->removeById($id);
    $this->assertNull($this->projects->find($id));
  }

  public function testTranslatorProfileGivesTierBadgesAfterModeration(): void {
    $uid = (int) $this->user('uebersetzerin')->id();
    $this->assertNull(Projects::parseLocalizeUrl('http://localize.drupal.org/user/1'));
    foreach (['https://localize.drupal.org/user/abc', 'https://localize.drupal.org.evil.example/user/1', 'https://localize.drupal.org/user/0', 'https://x@localize.drupal.org/user/5', 'https://localize.drupal.org:8443/user/5', 'https://localize.drupal.org/node/5'] as $bad) {
      $this->assertNull(Projects::parseLocalizeUrl($bad), $bad);
    }
    $this->assertSame('https://localize.drupal.org/user/213434', Projects::parseLocalizeUrl('https://localize.drupal.org/user/213434/')['url']);
    $this->assertNotNull($this->projects->addTranslation($uid, 'https://example.org/user/1'));
    $this->assertNull($this->projects->addTranslation($uid, 'https://localize.drupal.org/user/213434'));
    $this->assertNotNull($this->projects->addTranslation($uid, 'https://localize.drupal.org/user/999'), 'nur ein Profil je Mitglied');
    $row = $this->projects->list($uid)[0];
    $this->assertSame(Projects::L10N, $row['kind']);
    $this->assertFalse($this->projects->changeByOwner($uid, (int) $row['id'], 'module', 'maintainer'), 'Übersetzung lässt sich nicht umwidmen');
    $this->assertArrayNotHasKey('uebersetzer', $this->container->get('dc_community.badges')->awardedMap($uid), 'ohne Bestätigung kein Abzeichen');
    $this->projects->changeByModerator((int) $row['id'], 'module', 'maintainer', TRUE, 1500);
    $this->assertSame(Projects::L10N, $this->projects->find((int) $row['id'])['kind']);
    $this->assertSame(1500, (int) $this->projects->find((int) $row['id'])['amount']);
    $map = $this->container->get('dc_community.badges')->awardedMap($uid);
    $this->assertArrayHasKey('uebersetzer', $map);
    $this->assertArrayHasKey('uebersetzer_silber', $map);
    $this->assertArrayNotHasKey('uebersetzer_gold', $map);
    $this->assertArrayNotHasKey('modulautor', $map, 'kein Modul-Abzeichen durch die Übersetzung');
    $this->projects->changeByModerator((int) $row['id'], '', '', TRUE, 120000);
    $this->assertArrayHasKey('uebersetzer_gold', $this->container->get('dc_community.badges')->awardedMap($uid));
    $this->assertCount(1, $this->projects->queue(FALSE, ['kind' => Projects::L10N]));
    $this->assertCount(0, $this->projects->queue(FALSE, ['kind' => 'module']));
  }

  public function testModerationAndMemberFormsBuildForProjectsAndTranslations(): void {
    $user = $this->user('formen');
    $uid = (int) $user->id();
    $this->projects->add($uid, 'https://www.drupal.org/project/views', 'module', 'maintainer');
    $this->projects->addTranslation($uid, 'https://localize.drupal.org/user/213434');
    $rows = $this->projects->list($uid);
    $builder = $this->container->get('form_builder');
    foreach ($rows as $row) {
      $form = $builder->getForm(\Drupal\dc_community\Form\ProjectEditForm::class, (int) $row['id']);
      $this->assertArrayHasKey('verified', $form);
      $this->assertSame($row['kind'] === Projects::L10N, isset($form['amount']));
    }
    $member = $builder->getForm(\Drupal\dc_community\Form\DrupalOrgForm::class, $user);
    $this->assertArrayHasKey('l10n', $member);
    $this->assertCount(2, array_filter(array_keys($member['projects']), 'is_int'));
    $page = \Drupal\dc_community\Controller\ProjectsReviewController::create($this->container)->page();
    $this->assertArrayHasKey('review', $page);
    $this->assertArrayHasKey('filter', $page);
  }

  public function testQueueFilters(): void {
    $a = (int) $this->user('anna')->id();
    $b = (int) $this->user('bernd')->id();
    $this->projects->add($a, 'https://www.drupal.org/project/alpha_mod', 'module', 'maintainer');
    $this->projects->add($a, 'https://www.drupal.org/project/alpha_theme', 'theme', 'contributor');
    $this->projects->add($b, 'https://www.drupal.org/project/beta_mod', 'module', 'contributor');
    $this->projects->verify((int) $this->projects->list($a)[0]['id']);
    $titles = static fn (array $rows): array => array_column($rows, 'title');
    $this->assertCount(3, $this->projects->queue(FALSE, []));
    $this->assertSame(['alpha_mod'], $titles($this->projects->queue(FALSE, ['status' => 'bestaetigt'])));
    $this->assertCount(2, $this->projects->queue(FALSE, ['status' => 'offen']));
    $this->assertEqualsCanonicalizing(['alpha_mod', 'beta_mod'], $titles($this->projects->queue(FALSE, ['kind' => 'module'])));
    $this->assertSame(['beta_mod'], $titles($this->projects->queue(FALSE, ['kind' => 'module', 'role' => 'contributor'])));
    $this->assertEqualsCanonicalizing(['alpha_mod', 'alpha_theme'], $titles($this->projects->queue(FALSE, ['q' => 'anna'])));
    $this->assertSame(['beta_mod'], $titles($this->projects->queue(FALSE, ['q' => 'beta'])));
    $this->assertCount(3, $this->projects->queue(FALSE, ['kind' => 'unbekannt', 'status' => 'quatsch']), 'ungültige Filter werden ignoriert');
    $this->assertSame([], $this->projects->queue(FALSE, ['q' => '%']), 'Platzhalter werden nicht als solche gedeutet');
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
