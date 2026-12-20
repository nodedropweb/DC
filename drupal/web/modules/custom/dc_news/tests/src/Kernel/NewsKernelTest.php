<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_news\Kernel;

use Drupal\dc_news\Articles;
use Drupal\dc_news\Feeds;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel-Test: Feeds, Blöcke und Artikel (ADR-0062).
 */
#[Group('dc_news')]
#[RunTestsInSeparateProcesses]
final class NewsKernelTest extends KernelTestBase {

  protected static $modules = ['system', 'user', 'field', 'file', 'text', 'filter', 'editor', 'ckeditor5', 'node', 'block', 'dc_news'];

  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['system', 'node', 'filter', 'dc_news']);
  }

  private function rss(array $titles, string $host = 'https://www.drupal.org/x/'): string {
    $items = '';
    foreach ($titles as $i => $t) {
      $items .= "<item><title>$t</title><link>$host$i</link><pubDate>Wed, 16 Dec 2026 10:00:0$i +0000</pubDate></item>";
    }
    return "<?xml version=\"1.0\"?><rss version=\"2.0\"><channel>$items</channel></rss>";
  }

  private function feeds(array $responses): Feeds {
    return new Feeds(new Client(['handler' => HandlerStack::create(new MockHandler($responses))]), $this->container->get('state'), $this->container->get('cache_tags.invalidator'), $this->container->get('logger.factory')->get('dc_news'));
  }

  public function testParseRejectsForeignLinksAndDoctypes(): void {
    $this->assertCount(1, Feeds::parse($this->rss(['a'])));
    $this->assertCount(1, Feeds::parse($this->rss(['a'], 'https://classic.drupal.org/x/')));
    $this->assertSame([], Feeds::parse($this->rss(['a'], 'https://evil.example/')));
    $this->assertSame([], Feeds::parse($this->rss(['a'], 'https://drupal.org.evil.example/')));
    $this->assertSame([], Feeds::parse($this->rss(['a'], 'javascript:alert(1)//')));
    $this->assertSame([], Feeds::parse('<!DOCTYPE rss [<!ENTITY a "b">]>' . $this->rss(['a'])));
    $this->assertSame([], Feeds::parse('kein xml'));
  }

  public function testSplitAdvisory(): void {
    $this->assertSame(['title' => 'Key auth', 'detail' => 'Critical · Access bypass'], Feeds::splitAdvisory('Key auth - Critical - Access bypass - SA-CONTRIB-2026-0419'));
    $this->assertSame(['title' => 'Upcoming release - PSA-2026-11-16', 'detail' => ''], Feeds::splitAdvisory('Upcoming release - PSA-2026-11-16'));
  }

  public function testLatestStablePerBranch(): void {
    $items = Feeds::parse($this->rss(['drupal 11.2.1', 'drupal 12.0.0-rc1', 'drupal 11.3.0', 'drupal 11.3.2', 'drupal 10.6.4']));
    $this->assertSame(['11.3.2', '11.2.1', '10.6.4'], array_column(Feeds::latestStable($items), 'version'));
  }

  public function testRefreshKeepsLastStateOnFailure(): void {
    $ok = fn (string $t) => new Response(200, [], $this->rss([$t]));
    $this->feeds([$ok('drupal 11.3.2'), $ok('core'), $ok('contrib'), $ok('psa')])->refresh();
    $feeds = $this->feeds([new Response(503), new Response(503), $ok('neu'), new Response(503)]);
    $feeds->refresh();
    $this->assertSame('11.3.2', $feeds->versions()[0]['version']);
    $titles = array_column($feeds->security(10), 'title');
    sort($titles);
    $this->assertSame(['core', 'neu', 'psa'], $titles);
  }

  public function testArticlesStickyFirstAndOnlyPublished(): void {
    $this->setUpCurrentUserWithAccess();
    foreach ([['alt angeheftet', 1, 1, 100], ['neu', 0, 1, 200], ['Entwurf', 0, 0, 300]] as [$title, $sticky, $status, $created]) {
      Node::create(['type' => 'news', 'title' => $title, 'sticky' => $sticky, 'status' => $status, 'created' => $created, 'field_news_body' => 'Text'])->save();
    }
    $titles = array_map(static fn ($r) => (string) $r['title']['link']['#title'], Articles::build(5));
    $this->assertSame(['alt angeheftet', 'neu'], $titles);
  }

  public function testOnlyEditorsMayWrite(): void {
    User::create(['name' => 'admin', 'uid' => 1])->save();
    $member = User::create(['name' => 'mitglied']);
    $member->save();
    $editor = User::create(['name' => 'redaktion', 'roles' => ['news_editor']]);
    $editor->save();
    // Ohne „Inhalte ansehen“ darf niemand etwas anlegen.
    (Role::load('authenticated') ?? Role::create(['id' => 'authenticated', 'label' => 'Mitglied']))->grantPermission('access content')->save();
    $access = $this->container->get('entity_type.manager')->getAccessControlHandler('node');
    $this->assertFalse($access->createAccess('news', $member));
    $this->assertTrue($access->createAccess('news', $editor));
    $this->assertNotNull(Role::load('news_editor'));
  }

  private function setUpCurrentUserWithAccess(): void {
    User::create(['name' => 'anon', 'uid' => 0, 'status' => 0])->save();
    $role = Role::load('anonymous') ?? Role::create(['id' => 'anonymous', 'label' => 'Gast']);
    $role->grantPermission('access content')->save();
  }

  public function testTeaserShowsOnlyIntro(): void {
    $node = Node::create(['type' => 'news', 'title' => 'Mit Zwischenüberschrift', 'status' => 1,
      'field_news_body' => ['value' => "<p>Die Einleitung.</p>\n<h3>Was ist neu?</h3>\n<p>Mehr.</p>", 'format' => 'news_html']]);
    $node->save();
    $this->assertSame('Die Einleitung.', \Drupal\dc_news\Articles::intro($node));
  }

  public function testLightboxWrapsLocalImages(): void {
    $attachment = new class {

      public function attach(array &$page): void {
        $page['#attached']['library'][] = 'colorbox/colorbox';
      }

    };
    $this->container->set('colorbox.attachment', $attachment);
    $filter = $this->container->get('plugin.manager.filter')->createInstance('dc_news_lightbox');
    $text = '<p>Text</p><figure><img src="/sites/default/files/a.png" alt="Ein Bild"><figcaption>Unterschrift</figcaption></figure>'
      . '<p><img src="https://fremd.example/b.png" alt="fremd"></p><p><a href="/x"><img src="/sites/default/files/c.png" alt="schon verlinkt"></a></p>';
    $result = $filter->process($text, 'de');
    $html = (string) $result->getProcessedText();
    $this->assertStringContainsString('<a href="/sites/default/files/a.png" class="colorbox" data-colorbox-gallery="news" title="Unterschrift"><img', $html);
    $this->assertStringNotContainsString('href="https://fremd.example', $html, 'Fremde Bilder bekommen keinen Link.');
    $this->assertSame(1, substr_count($html, 'class="colorbox"'), 'Nur das eigene, noch nicht verlinkte Bild.');
    $this->assertContains('colorbox/colorbox', $result->getAttachments()['library']);
  }

  public function testLightboxDoesNothingWithoutColorbox(): void {
    $filter = $this->container->get('plugin.manager.filter')->createInstance('dc_news_lightbox');
    $text = '<p><img src="/sites/default/files/a.png" alt="Bild"></p>';
    $this->assertSame($text, (string) $filter->process($text, 'de')->getProcessedText());
  }

}
