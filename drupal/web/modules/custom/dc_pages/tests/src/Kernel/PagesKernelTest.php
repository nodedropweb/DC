<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_pages\Kernel;

use Drupal\Core\Extension\Requirement\RequirementSeverity;
use Drupal\dc_pages\Hook\RequirementsHooks;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel-Test: feste Seiten (Inhaltstyp, Startseiten, Adressen, Fußzeile, offene Punkte).
 *
 */

#[Group('dc_pages')]
#[RunTestsInSeparateProcesses]
final class PagesKernelTest extends KernelTestBase {

  protected static $modules = ['system', 'user', 'field', 'text', 'filter', 'editor', 'ckeditor5', 'node', 'block', 'path_alias', 'dc_pages'];

  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('path_alias');
    $this->installEntitySchema('node');
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['system', 'node', 'filter', 'dc_pages']);
    $this->container->get('theme_installer')->install(['dc_theme']);
    $this->config('system.theme')->set('default', 'dc_theme')->save();
    $this->container->get('theme.manager')->setActiveTheme($this->container->get('theme.initialization')->initTheme('dc_theme'));
    $this->container->get('router.builder')->rebuild();
    Role::create(['id' => 'anonymous', 'label' => 'anon'])->save();
    \Drupal\user\Entity\Role::load('anonymous')?->grantPermissions(['access content'])->save();
    User::create(['name' => 'anon', 'status' => 0])->save();
    $this->container->get('current_user')->setAccount(User::getAnonymousUser());
    $this->container->get('module_handler')->loadInclude('dc_pages', 'install');
  }

  private function page(string $title): Node {
    $ids = $this->container->get('entity_type.manager')->getStorage('node')->getQuery()->accessCheck(FALSE)
      ->condition('type', 'static_page')->condition('title', $title)->execute();
    $this->assertCount(1, $ids, $title);
    return Node::load((int) reset($ids));
  }

  public function testSeedCreatesSevenPublishedPagesWithFixedAddresses(): void {
    $this->assertSame(7, dc_pages_seed());
    $mgr = $this->container->get('path_alias.manager');
    foreach (['impressum' => 'Impressum', 'datenschutz' => 'Datenschutz', 'kontakt' => 'Kontakt', 'team' => 'Team', 'verhaltensregeln' => 'Verhaltensregeln', 'infos' => 'Über Drupal Center', 'uebersetzen' => 'Übersetzen'] as $slug => $title) {
      $node = $this->page($title);
      $this->assertTrue($node->isPublished(), $title);
      $this->assertSame('/node/' . $node->id(), $mgr->getPathByAlias('/' . $slug), $slug);
      $this->assertSame('page_html', $node->get('field_page_body')->format);
    }
  }

  public function testSeedIsRepeatableAndKeepsEditedPages(): void {
    dc_pages_seed();
    $imp = $this->page('Impressum');
    $imp->set('field_page_body', ['value' => '<p>Eigener Text</p>', 'format' => 'page_html'])->save();
    $this->assertSame(0, dc_pages_seed());
    $this->assertStringContainsString('Eigener Text', (string) $this->page('Impressum')->get('field_page_body')->value);
    $this->assertCount(7, \Drupal::entityTypeManager()->getStorage('node')->loadByProperties(['type' => 'static_page']));
    $this->assertCount(7, \Drupal::entityTypeManager()->getStorage('path_alias')->loadMultiple());
  }

  public function testFooterLinksFollowOrderAndHideUnpublished(): void {
    dc_pages_seed();
    $links = $this->container->get('dc_pages.links')->footer();
    $this->assertSame(['Über Drupal Center', 'Übersetzen', 'Verhaltensregeln', 'Team', 'Kontakt', 'Datenschutz', 'Impressum'], array_column($links, 'label'));
    $this->assertSame('/impressum', end($links)['url']);
    $team = $this->page('Team');
    $team->setUnpublished()->save();
    $this->assertNotContains('Team', array_column($this->container->get('dc_pages.links')->footer(), 'label'));
  }

  public function testPagesRenderAndShowDraftNotice(): void {
    dc_pages_seed();
    $build = $this->container->get('entity_type.manager')->getViewBuilder('node')->view($this->page('Impressum'), 'full');
    $html = (string) $this->container->get('renderer')->renderRoot($build);
    $this->assertStringContainsString('Angaben gemäß § 5 DDG', $html);
    $this->assertStringContainsString('ENTWURF', $html);
    $this->assertStringContainsString('PLATZHALTER', $html);
  }

  public function testPrivacyPageIsTakenFromDraftWithMarkedPlaceholders(): void {
    dc_pages_seed();
    $body = (string) $this->page('Datenschutz')->get('field_page_body')->value;
    $this->assertStringContainsString('<h2>Cookies und lokaler Speicher</h2>', $body);
    $this->assertStringContainsString('keine IP-Adresse', $body);
    $this->assertStringContainsString('[PLATZHALTER: Hoster]', $body);
    $this->assertStringNotContainsString('`', $body, 'Markdown-Reste');
    $this->assertStringNotContainsString('**', $body, 'Markdown-Reste');
    $this->assertStringNotContainsString('[Hoster]', $body, 'Jede Lücke trägt das Wort PLATZHALTER.');
  }

  public function testOpenItemsListEverythingAfterSeedAndNothingWhenDone(): void {
    dc_pages_seed();
    $open = $this->container->get('dc_pages.open_items')->all();
    $reasons = [];
    foreach ($open as $i) {
      $reasons[$i['title']][] = $i['reason'];
    }
    $this->assertEqualsCanonicalizing(['Impressum', 'Datenschutz', 'Kontakt', 'Team', 'Verhaltensregeln', 'Über Drupal Center'], array_keys($reasons));
    $this->assertNotContains('Entwurfshinweis steht noch', $reasons['Über Drupal Center'], 'Die Infoseite hat keinen Entwurfshinweis, nur eine Lücke.');
    $this->assertContains('Platzhalter offen', $reasons['Impressum']);
    $this->assertContains('Entwurfshinweis steht noch', $reasons['Impressum']);

    foreach (\Drupal::entityTypeManager()->getStorage('node')->loadByProperties(['type' => 'static_page']) as $node) {
      $node->set('field_page_body', ['value' => '<p>Fertig.</p>', 'format' => 'page_html'])->save();
    }
    $this->assertSame([], $this->container->get('dc_pages.open_items')->all());
  }

  public function testMissingOrUnpublishedRequiredPagesAreReported(): void {
    $this->assertEqualsCanonicalizing(
      [['title' => 'Impressum', 'reason' => 'Pflichtseite fehlt'], ['title' => 'Datenschutz', 'reason' => 'Pflichtseite fehlt']],
      $this->container->get('dc_pages.open_items')->all()
    );
    dc_pages_seed();
    foreach (\Drupal::entityTypeManager()->getStorage('node')->loadByProperties(['type' => 'static_page']) as $node) {
      $node->set('field_page_body', ['value' => '<p>Fertig.</p>', 'format' => 'page_html']);
      if (in_array($node->label(), ['Datenschutz', 'Team'], TRUE)) {
        $node->setUnpublished();
      }
      $node->save();
    }
    $this->assertEqualsCanonicalizing(
      [['title' => 'Datenschutz', 'reason' => 'Pflichtseite nicht veröffentlicht'], ['title' => 'Team', 'reason' => 'nicht veröffentlicht']],
      $this->container->get('dc_pages.open_items')->all()
    );
  }

  public function testStatusReportWarnsWhileOpenAndIsOkWhenDone(): void {
    dc_pages_seed();
    $r = (new RequirementsHooks())->runtime()['dc_pages_open'];
    $this->assertSame(RequirementSeverity::Warning, $r['severity']);
    $this->assertStringContainsString('Impressum', $r['description']);
    foreach (\Drupal::entityTypeManager()->getStorage('node')->loadByProperties(['type' => 'static_page']) as $node) {
      $node->set('field_page_body', ['value' => '<p>Fertig.</p>', 'format' => 'page_html'])->save();
    }
    $this->assertSame(RequirementSeverity::OK, (new RequirementsHooks())->runtime()['dc_pages_open']['severity']);
  }

  public function testEditorRoleCanEditButNotDeleteAndFormatIsRestricted(): void {
    $role = Role::load('page_editor');
    $this->assertNotNull($role);
    foreach (['create static_page content', 'edit any static_page content', 'use text format page_html', 'access content overview'] as $perm) {
      $this->assertTrue($role->hasPermission($perm), $perm);
    }
    $this->assertFalse($role->hasPermission('delete any static_page content'), 'Löschen bleibt der Administration.');
    $this->assertFalse($role->isAdmin());
    $this->assertSame(['page_html'], \Drupal\field\Entity\FieldConfig::loadByName('node', 'static_page', 'field_page_body')->getSetting('allowed_formats'), 'Seiten nur im Seitenformat.');
    $build = ['#type' => 'processed_text', '#text' => '<script>alert(1)</script><p onclick="x()">ok</p><h2>T</h2><h4>nein</h4>', '#format' => 'page_html'];
    $out = (string) \Drupal::service('renderer')->renderRoot($build);
    $this->assertStringNotContainsString('<script', $out);
    $this->assertStringNotContainsString('onclick', $out);
    $this->assertStringContainsString('<h2>T</h2>', $out);
    $this->assertStringNotContainsString('<h4>', $out, 'Überschrift 1 und 4 sind nicht erlaubt.');
  }

  public function testTranslationPageExplainsAndLinksOnlyToDrupalOrg(): void {
    dc_pages_seed();
    $body = (string) $this->page('Übersetzen')->get('field_page_body')->value;
    foreach (['Was ist der Übersetzungsserver?', 'So machst du mit', 'Welche Rollen gibt es?', 'Die wichtigsten Stilregeln', 'Für wen wir übersetzen', 'Direkt loslegen', 'GNU GPL v2', 'localize.drupal.de'] as $needle) {
      $this->assertStringContainsString($needle, $body);
    }
    $this->assertStringNotContainsString('PLATZHALTER', $body, 'Die Seite ist fertig, kein Platzhalter.');
    $this->assertMatchesRegularExpression('~<h2>Direkt loslegen</h2>~', $body);
    preg_match_all('~href="([^"]+)"~', $body, $m);
    $this->assertGreaterThan(2, count($m[1]));
    foreach ($m[1] as $url) {
      $this->assertMatchesRegularExpression('~^(/fragen|https://localize\.drupal\.(org|de)(/|$))~', $url, 'Nur interne Links, der Übersetzungsserver und das deutsche Team.');
    }
    $this->assertNotContains('Übersetzen', array_keys(array_column($this->container->get('dc_pages.open_items')->all(), 'reason', 'title')), 'Keine offenen Punkte an dieser Seite.');
  }

  public function testUpdateAddsTranslationPageOnlyAndKeepsDeletedPagesDeleted(): void {
    dc_pages_seed();
    $this->page('Übersetzen')->delete();
    $this->page('Team')->delete();
    $this->assertSame('Seite Übersetzen: 1 angelegt.', dc_pages_update_10001());
    $this->assertSame('Seite Übersetzen: 0 angelegt.', dc_pages_update_10001());
    $this->assertNotNull($this->page('Übersetzen'));
    $this->assertCount(0, \Drupal::entityTypeManager()->getStorage('node')->loadByProperties(['type' => 'static_page', 'title' => 'Team']), 'Bewusst gelöschte Seiten kommen nicht zurück.');
  }

  public function testPrivacyPageNamesExternalMediaAndConsent(): void {
    dc_pages_seed(['datenschutz']);
    $body = (string) $this->page('Datenschutz')->get('field_page_body')->value;
    foreach (['Externe Inhalte im Handbuch', 'youtube-nocookie.com', 'Datenschutz-Einstellungen', 'klaro', 'Handbuch-Beiträge'] as $needle) {
      $this->assertStringContainsString($needle, $body, $needle);
    }
    $this->assertStringNotContainsString('Ein Cookie-Banner ist daher nicht nötig', $body);
    $this->assertStringContainsString('<code>dc_layout</code>', $body);
    $this->assertStringContainsString('Profilbild (freiwillig)', $body);
  }

  public function testUpdateCompletesAnOldPrivacyPageOnceAndSparesEditedSentences(): void {
    dc_pages_seed(['datenschutz']);
    $node = $this->page('Datenschutz');
    $edits = \Drupal\Component\Serialization\Yaml::decode((string) file_get_contents(\Drupal::service('extension.list.module')->getPath('dc_pages') . '/data/datenschutz-nachtrag.yml'))['edits'];
    // Spätere Änderungen zuerst zurücknehmen, sonst passen die älteren nicht.
    $data = \Drupal::service('extension.list.module')->getPath('dc_pages') . '/data/';
    $later = [];
    foreach (['datenschutz-design-bild.yml', 'datenschutz-profil.yml', 'datenschutz-messenger.yml', 'datenschutz-knoepfe.yml', 'datenschutz-medien.yml'] as $file) {
      $later = array_merge($later, \Drupal\Component\Serialization\Yaml::decode((string) file_get_contents($data . $file))['edits']);
    }
    $old = (string) $node->get('field_page_body')->value;
    foreach (array_merge($later, $edits) as $e) {
      $old = str_replace($e['new'], $e['old'], $old);
    }
    $this->assertStringNotContainsString('Externe Inhalte im Handbuch', $old);
    // Die Redaktion hat den Cookie-Absatz schon selbst umgeschrieben: bleibt unberührt.
    $edited = str_replace('Ein Cookie-Banner ist daher nicht nötig.', 'Unser eigener Text.', $old);
    $node->set('field_page_body', ['value' => $edited, 'format' => 'page_html'])->save();
    $this->assertStringContainsString('1 von Hand geändert', dc_pages_update_10002());
    $body = (string) $this->page('Datenschutz')->get('field_page_body')->value;
    $this->assertStringContainsString('Externe Inhalte im Handbuch', $body);
    $this->assertStringContainsString('Unser eigener Text.', $body);
    $this->assertStringContainsString('0 Stellen ergänzt', dc_pages_update_10002());
    dc_pages_update_10003();
    dc_pages_update_10005();
    dc_pages_update_10006();
    dc_pages_update_10007();
    dc_pages_update_10008();
    $body = (string) $this->page('Datenschutz')->get('field_page_body')->value;
    $this->assertStringContainsString('„Bild laden“, „Video laden“ oder „Alle laden“', $body);
    $this->assertStringContainsString('„Immer erlauben …“', $body);
    $this->assertStringNotContainsString('Ja (dieses Mal)', $body);
    $this->assertStringContainsString('Profilbild (freiwillig)', $body);
  }

}
