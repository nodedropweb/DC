<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_handbook\Kernel;

use Drupal\dc_handbook\GuideMedia;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel-Test: Handbuch mit Medienlinks, Prüfung und Block „Inhalt hinzufügen“ (ADR-0052).
 *
 */

#[Group('dc_handbook')]
#[RunTestsInSeparateProcesses]
final class HandbookKernelTest extends KernelTestBase {

  protected static $modules = [
    'system', 'user', 'field', 'text', 'filter', 'node', 'options', 'link', 'comment', 'block', 'path_alias', 'file', 'image',
    'votingapi', 'editor', 'ckeditor5', 'ckeditor5_fullscreen', 'klaro', 'book', 'dc_community', 'dc_profile', 'dc_handbook',
  ];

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
    $this->installSchema('book', ['book']);
    $this->installSchema('file', ['file_usage']);
    $this->installSchema('user', ['users_data']);
    $this->installSchema('dc_community', ['dc_badge_award', 'dc_user_project']);
    $this->installConfig(['system', 'node', 'comment', 'votingapi', 'klaro', 'book', 'dc_community', 'dc_profile', 'dc_handbook']);
    User::create(['name' => 'root', 'status' => 1])->save();
    Role::create(['id' => 'authenticated', 'label' => 'Angemeldet'])->save();
    Role::create(['id' => 'anonymous', 'label' => 'Anonym'])->save();
    $this->container->get('module_handler')->loadInclude('dc_community', 'install');
    dc_community_ensure_moderator_role();
    $this->container->get('module_handler')->loadInclude('dc_handbook', 'install');
    dc_handbook_install();
    $this->container->get('theme_installer')->install(['dc_theme']);
    $this->config('system.theme')->set('default', 'dc_theme')->save();
    $this->container->get('theme.manager')->setActiveTheme($this->container->get('theme.initialization')->initTheme('dc_theme'));
  }

  private function user(string $name, array $roles = []): User {
    $u = User::create(['name' => $name, 'status' => 1, 'mail' => $name . '@example.invalid', 'roles' => $roles]);
    $u->save();
    return $u;
  }

  private function guide(User $author, string $title = 'Tipp', array $extra = []): Node {
    $node = Node::create($extra + [
      'type' => 'guide', 'title' => $title, 'uid' => $author->id(), 'status' => 1,
      'field_guide_topic' => 'theming', 'field_guide_summary' => 'Kurz', 'field_guide_body' => ['value' => '<p>Text</p>', 'format' => 'plain_text'],
    ]);
    $node->save();
    return $node;
  }

  public function testMediaParsing(): void {
    $v = GuideMedia::parse('https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=90');
    $this->assertSame('video', $v['type']);
    $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0&start=90', $v['embed']);
    $this->assertSame('dQw4w9WgXcQ', substr(GuideMedia::parse('https://youtu.be/dQw4w9WgXcQ')['source'], -11));
    $this->assertSame('video', GuideMedia::parse('https://www.youtube.com/shorts/dQw4w9WgXcQ')['type']);
    $this->assertSame('video', GuideMedia::parse('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ')['type']);
    $i = GuideMedia::parse('https://bilder.example.org/pfad/shot.PNG?v=2#frag');
    $this->assertSame('image', $i['type']);
    $this->assertSame('https://bilder.example.org/pfad/shot.PNG?v=2', $i['source']);
    foreach ([
      'http://www.youtube.com/watch?v=dQw4w9WgXcQ', 'https://www.youtube.com/watch?v=kurz', 'https://www.youtube.com/channel/abc',
      'https://evilyoutube.com/watch?v=dQw4w9WgXcQ', 'https://www.youtube.com.evil.example/watch?v=dQw4w9WgXcQ',
      'https://x.example.org/bild.svg', 'https://x.example.org/seite.html', 'http://x.example.org/bild.png', 'javascript:alert(1)',
      'https://user@x.example.org/bild.png', 'https://127.0.0.1/bild.png', 'https://localhost/bild.png', 'https://x.example.org:8443/bild.png', '',
    ] as $bad) {
      $this->assertNull(GuideMedia::parse($bad), $bad);
    }
  }

  public function testGuideIsUnpublishedByDefaultAndPermissionsAreSet(): void {
    $node = Node::create(['type' => 'guide', 'title' => 'x']);
    $this->assertFalse($node->isPublished());
    $member = Role::load('authenticated');
    foreach (['create guide content', 'edit own guide content', 'delete own guide content'] as $p) {
      $this->assertTrue($member->hasPermission($p), $p);
    }
    $this->assertFalse($member->hasPermission('review guides'));
    $mod = Role::load('moderator');
    foreach (['review guides', 'edit any guide content'] as $p) {
      $this->assertTrue($mod->hasPermission($p), $p);
    }
  }

  public function testFullViewShowsPlaceholdersOnlyAndSkipsInvalidLinks(): void {
    $author = $this->user('autorin');
    $node = $this->guide($author, 'Mit Medien', ['field_guide_media' => [
      ['uri' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'title' => 'Demo-Video'],
      ['uri' => 'https://bilder.example.org/a.png', 'title' => 'Ein Bild'],
      ['uri' => 'http://unsicher.example.org/b.png', 'title' => 'unsicher'],
      ['uri' => 'https://x.example.org/evil.svg', 'title' => 'svg'],
    ]]);
    $build = $this->container->get('entity_type.manager')->getViewBuilder('node')->view($node, 'full');
    $html = (string) $this->container->get('renderer')->renderRoot($build);
    $this->assertStringContainsString('guide-media__load', $html);
    $this->assertStringContainsString('data-src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0"', $html);
    $this->assertStringContainsString('data-src="https://bilder.example.org/a.png"', $html);
    $this->assertStringNotContainsString('<iframe', $html, 'Nichts wird vor dem Klick eingebettet');
    $this->assertStringNotContainsString('<img', $html, 'Kein Bild von fremden Servern vor dem Klick');
    $this->assertStringNotContainsString('unsicher.example.org', $html);
    $this->assertStringNotContainsString('evil.svg', $html);
    $this->assertStringContainsString('Alle laden', $html);
  }

  public function testChangesByMembersNeedReviewButModeratorsPublishDirectly(): void {
    $author = $this->user('schreiber');
    $mod = $this->user('mod', ['moderator']);
    $node = $this->guide($author);
    $this->container->get('current_user')->setAccount($author);
    $node = Node::load($node->id());
    $node->save();
    $this->assertTrue(Node::load($node->id())->isPublished(), 'ohne Änderung bleibt es veröffentlicht');
    $node->setTitle('Geändert');
    $node->save();
    $this->assertFalse(Node::load($node->id())->isPublished(), 'Änderung durch das Mitglied: erneute Prüfung');
    $this->container->get('current_user')->setAccount($mod);
    $this->assertTrue($this->container->get('dc_handbook.guides')->publish((int) $node->id()));
    $again = Node::load($node->id());
    $this->assertTrue($again->isPublished());
    $again->setTitle('Von der Moderation geändert');
    $again->save();
    $this->assertTrue(Node::load($node->id())->isPublished(), 'Moderation darf direkt ändern');
  }

  public function testReviewQueueCountsPublishAndReject(): void {
    $author = $this->user('einreicher');
    $mod = $this->user('pruefer', ['moderator']);
    $a = $this->guide($author, 'Eins', ['status' => 0]);
    $b = $this->guide($author, 'Zwei', ['status' => 0]);
    $reviews = $this->container->get('dc_community.reviews');
    $this->assertSame(2, $reviews->counts($mod)['guides']);
    $this->assertSame(0, $reviews->counts($author)['guides'], 'Mitglieder sehen keine Zahl');
    $this->assertTrue($reviews->canReview($mod));
    $this->assertFalse($reviews->canReview($author));
    $guides = $this->container->get('dc_handbook.guides');
    $this->assertCount(2, $guides->pending());
    $this->assertTrue($guides->publish((int) $a->id()));
    $this->assertFalse($guides->publish((int) $a->id()), 'nicht doppelt');
    $this->assertTrue($guides->reject((int) $b->id()));
    $this->assertNull(Node::load($b->id()));
    $this->assertFalse($guides->reject((int) $a->id()), 'Veröffentlichtes wird nicht über die Warteschlange gelöscht');
    $this->assertSame(0, $reviews->counts($mod)['guides']);
    $this->assertArrayHasKey('handbuch', $this->container->get('dc_community.badges')->awardedMap((int) $author->id()), 'Handbuch-Abzeichen nach Veröffentlichung');
  }

  public function testListShowsOnlyPublishedAndFiltersByTopic(): void {
    $author = $this->user('liste');
    $this->guide($author, 'Sichtbar Theming');
    $this->guide($author, 'Sichtbar Module', ['field_guide_topic' => 'module']);
    $this->guide($author, 'Versteckt', ['status' => 0]);
    $guides = $this->container->get('dc_handbook.guides');
    $this->assertSame(2, $guides->count());
    $this->assertSame(1, $guides->count('module'));
    $this->assertSame(2, $guides->count('gibtsnicht'), 'unbekanntes Thema filtert nicht');
    $rows = $guides->list('module', 10, 0);
    $this->assertSame('Sichtbar Module', $rows[0]['title']);
    $this->assertSame('Module und Konfiguration', $rows[0]['topic']);
  }

  public function testAddContentBlockForGuestsAndMembers(): void {
    NodeType::create(['type' => 'question', 'name' => 'Frage'])->save();
    $block = $this->container->get('plugin.manager.block')->createInstance('dc_community_add_content');
    $guest = $block->build();
    $this->assertSame([], $guest['#props']['items']);
    $this->assertNotSame('', $guest['#props']['login_url']);
    $authenticated = Role::load('authenticated');
    $authenticated->grantPermission('access content')->save();
    $member = $this->user('mitglied');
    $this->container->get('current_user')->setAccount($member);
    $this->assertTrue($member->hasPermission('create guide content'), 'Recht fehlt: ' . implode(', ', $member->getRoles()));
    $build = $block->build();
    $labels = array_column($build['#props']['items'], 'label');
    $this->assertContains('Handbuch-Beitrag einreichen', $labels);
    $this->assertNotContains('Frage stellen', $labels, 'ohne Recht kein Knopf');
    $html = (string) $this->container->get('renderer')->renderRoot($build);
    $this->assertStringContainsString('/node/add/guide', $html);
  }

  public function testHandbookFormatKeepsStructureAndDropsEverythingElse(): void {
    $html = '<h2>Titel</h2><p>Text <strong>fett</strong> <a href="https://e.example/x" onclick="x()">Link</a></p>'
      . '<img src="https://t.example/a.png"><iframe src="https://t.example"></iframe><script>alert(1)</script><p style="color:red">s</p>'
      . '<table><thead><tr><th>A</th></tr></thead><tbody><tr><td>1</td></tr></tbody></table>'
      . '<pre><code class="language-php">echo 1;</code></pre><ul><li>a</li></ul><blockquote>q</blockquote><hr>';
    $build = ['#type' => 'processed_text', '#text' => $html, '#format' => 'handbook_html'];
    $out = (string) \Drupal::service('renderer')->renderRoot($build);
    foreach (['<h2>', '<strong>', '<table>', '<th>', 'language-php', '<blockquote>', '<hr>', '<li>'] as $keep) {
      $this->assertStringContainsString($keep, $out, $keep);
    }
    $this->assertStringContainsString('rel="nofollow"', $out);
    foreach (['<img', '<iframe', '<script', 'onclick', 'style='] as $drop) {
      $this->assertStringNotContainsString($drop, $out, $drop);
    }
  }

  public function testEditorConfigIsValidAndOffersFullscreen(): void {
    $editor = $this->container->get('entity_type.manager')->getStorage('editor')->load('handbook_html');
    $this->assertNotNull($editor);
    $this->assertContains('Fullscreen', $editor->getSettings()['toolbar']['items']);
    $this->assertFalse($editor->getSettings()['image_upload']['status'] ?? $editor->get('image_upload')['status']);
    $violations = $this->container->get('config.typed')->createFromNameAndData('editor.editor.handbook_html', $editor->toArray())->validate();
    $messages = [];
    foreach ($violations as $v) {
      $messages[] = $v->getPropertyPath() . ': ' . $v->getMessage();
    }
    $this->assertSame([], $messages);
  }

  public function testBodyFieldOffersOnlyTheHandbookFormat(): void {
    $form = ['field_guide_body' => ['widget' => [0 => ['#type' => 'text_format']]]];
    $state = new \Drupal\Core\Form\FormState();
    $this->container->get(\Drupal\dc_handbook\Hook\GuideHooks::class)->formAlter($form, $state, 'node_guide_form');
    $this->assertSame(['handbook_html'], $form['field_guide_body']['widget'][0]['#allowed_formats']);
    $this->assertContains([self::class === '' ? '' : \Drupal\dc_handbook\Hook\GuideHooks::class, 'validateMedia'], $form['#validate']);
  }

  public function testKlaroIsConfiguredInGermanWithOnlyOurServices(): void {
    $texts = $this->config('klaro.texts');
    $this->assertSame('Datenschutz-Einstellungen', $texts->get('consentModal.title'));
    $this->assertSame('Akzeptieren', $texts->get('ok'));
    $storage = $this->container->get('entity_type.manager')->getStorage('klaro_app');
    $youtube = $storage->load('youtube');
    $this->assertTrue($youtube->status());
    $this->assertFalse((bool) $youtube->get('default'), 'YouTube ist standardmäßig aus');
    $this->assertFalse((bool) $youtube->get('required'));
    $images = $storage->load('external_images');
    $this->assertNotNull($images);
    $this->assertFalse((bool) $images->get('default'));
    $this->assertFalse($storage->load('vimeo')->status(), 'Vimeo wird nicht gebraucht');
    foreach (['anonymous', 'authenticated'] as $role) {
      $this->assertTrue(Role::load($role)->hasPermission('use klaro'), $role);
    }
    dc_handbook_configure_klaro();
    $this->assertCount(1, $storage->loadByProperties(['id' => 'external_images']), 'wiederholbar');
  }

  public function testMediaPlaceholdersNameTheKlaroServiceAndStayBlocked(): void {
    $node = $this->guide($this->user('klaroautor'), 'Klaro', ['field_guide_media' => [
      ['uri' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'title' => 'V'],
      ['uri' => 'https://bilder.example.org/a.png', 'title' => 'B'],
    ]]);
    $build = $this->container->get('entity_type.manager')->getViewBuilder('node')->view($node, 'full');
    $html = (string) $this->container->get('renderer')->renderRoot($build);
    $this->assertStringContainsString('data-service="youtube"', $html);
    $this->assertStringContainsString('data-service="external_images"', $html);
    $this->assertStringContainsString('guide-media__always', $html);
    $this->assertStringContainsString('rel="open-consent-manager"', $html);
    $this->assertStringNotContainsString('<iframe', $html);
    $this->assertStringNotContainsString('<img', $html);
  }

  public function testSeedCreatesGuidesOnce(): void {
    $this->installConfig(['filter']);
    $count = dc_handbook_seed();
    $this->assertSame(36, $count);
    $this->assertSame(0, dc_handbook_seed());
    $guides = \Drupal::entityTypeManager()->getStorage('node')->loadByProperties(['type' => 'guide']);
    $this->assertCount(36, $guides);
    // Das Verzeichnis zeigt nur, was die angemeldete Person sehen darf.
    $this->container->get('current_user')->setAccount(User::load(1));
    $book = $this->container->get('dc_handbook.guides')->book();
    $this->assertNotNull($book);
    $this->assertSame('Willkommen im Handbuch des Drupal Center', $book['root']->label());
    $this->assertCount(36, $book['nids']);
    $this->assertSame(['Teil 1: Einstieg', 'Teil 2: Website aufbauen', 'Teil 3: Redaktion', 'Teil 4: Betrieb', 'Teil 5: Entwickeln', 'Teil 6: Drupal 12'],
      array_map(static fn (array $e) => $e['node']->label(), $book['entries']));
    $this->assertSame('Was ist überhaupt Drupal?', $book['entries'][0]['below'][0]['node']->label());
    $filter = \Drupal::entityTypeManager()->getStorage('filter_format')->load('handbook_html');
    $this->assertNotNull($filter);
    foreach ($guides as $guide) {
      $this->assertTrue($guide->isPublished(), $guide->label());
      $this->assertCount(0, $guide->get('field_guide_topic')->validate(), $guide->label());
      $this->assertCount(0, $guide->get('field_guide_version')->validate(), $guide->label());
      $this->assertLessThanOrEqual(255, mb_strlen($guide->get('field_guide_summary')->value), $guide->label());
      $html = (string) $guide->get('field_guide_body')->value;
      $this->assertGreaterThan(200, strlen($html), $guide->label());
      $this->assertDoesNotMatchRegularExpression('~data-list-item-id|<img|<iframe|<script~', $html, $guide->label());
    }
  }

}
