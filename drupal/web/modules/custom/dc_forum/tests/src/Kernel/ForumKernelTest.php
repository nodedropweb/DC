<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_forum\Kernel;

use Drupal\comment\Entity\Comment;
use Drupal\dc_forum\Controller\ForumController;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\taxonomy\Entity\Term;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel-Test: Kategorien, Themenliste, Filter, Rechte, Ausgabe.
 *
 */

#[Group('dc_forum')]
#[RunTestsInSeparateProcesses]
final class ForumKernelTest extends KernelTestBase {

  protected static $modules = [
    'system', 'user', 'field', 'text', 'filter', 'node', 'comment', 'taxonomy', 'block', 'path_alias',
    'link', 'options', 'votingapi', 'editor', 'ckeditor5', 'image', 'file', 'dc_community', 'dc_forum',
  ];

  private array $cat = [];
  private User $alice;
  private User $bob;

  protected function setUp(): void {
    parent::setUp();
    foreach (['user', 'path_alias', 'node', 'comment', 'taxonomy_term', 'vote', 'vote_result'] as $e) {
      $this->installEntitySchema($e);
    }
    $this->installSchema('comment', ['comment_entity_statistics']);
    $this->installSchema('node', ['node_access']);
    // Kernel-Tests führen hook_install nicht aus: Statistik-Pflege wie in einer echten Installation einschalten.
    $this->container->get('state')->set('comment.maintain_entity_statistics', TRUE);
    $this->installConfig(['system', 'node', 'filter', 'comment', 'taxonomy', 'votingapi', 'dc_community', 'dc_forum']);
    $this->container->get('theme_installer')->install(['dc_theme']);
    $this->config('system.theme')->set('default', 'dc_theme')->save();
    $this->container->get('theme.manager')->setActiveTheme($this->container->get('theme.initialization')->initTheme('dc_theme'));
    $this->container->get('router.builder')->rebuild();
    Role::create(['id' => 'authenticated', 'label' => 'a'])->save();
    Role::create(['id' => 'anonymous', 'label' => 'anon'])->save();
    \Drupal\user\Entity\Role::load('anonymous')?->grantPermissions(['access content', 'access comments'])->save();
    \Drupal\user\Entity\Role::load('authenticated')?->grantPermissions(['access content', 'access comments', 'create question content'])->save();
    User::create(['name' => 'anon', 'status' => 0])->save();
    $this->alice = User::create(['name' => 'alice', 'status' => 1]);
    $this->alice->save();
    $this->bob = User::create(['name' => 'bob', 'status' => 1]);
    $this->bob->save();
    foreach (['A', 'B'] as $n) {
      $t = Term::create(['vid' => 'categories', 'name' => "Kat $n"]);
      $t->save();
      $this->cat[$n] = (int) $t->id();
    }
  }

  private function requestWithSession(Request $request): Request {
    $request->setSession(new \Symfony\Component\HttpFoundation\Session\Session(new \Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage()));
    return $request;
  }

  private function question(string $title, string $cat, ?User $author = NULL, bool $published = TRUE): Node {
    $n = Node::create([
      'type' => 'question', 'title' => $title, 'uid' => ($author ?? $this->alice)->id(),
      'status' => (int) $published, 'field_category' => $this->cat[$cat],
      'field_question_body' => ['value' => 'x', 'format' => 'forum_html'],
    ]);
    $n->save();
    return $n;
  }

  private function answer(Node $q, User $by): Comment {
    $c = Comment::create([
      'entity_type' => 'node', 'entity_id' => $q->id(), 'field_name' => 'comments', 'comment_type' => 'answer',
      'uid' => $by->id(), 'status' => 1, 'comment_body' => ['value' => 'a', 'format' => 'forum_html'],
    ]);
    $c->save();
    return $c;
  }

  private function titles(string $filter, ?string $cat = NULL): array {
    $this->container->get('current_user')->setAccount(User::getAnonymousUser());
    $r = $this->container->get('dc_forum.topics')->list($filter, $cat ? $this->cat[$cat] : NULL, 0);
    return array_column($r['rows'], 'title');
  }

  public function testFiltersAndCategories(): void {
    $open = $this->question('Offen', 'A');
    $solved = $this->question('Gelöst', 'A');
    $busy = $this->question('Viel los', 'B');
    $this->question('Entwurf', 'A', NULL, FALSE);
    $a = $this->answer($solved, $this->bob);
    $this->container->get('dc_community.accepted_answer')->accept($solved, $a, $this->alice);
    foreach ([1, 2, 3] as $_) { $this->answer($busy, $this->bob); }

    $this->assertEqualsCanonicalizing(['Offen', 'Gelöst', 'Viel los'], $this->titles('neu'), 'Entwurf bleibt verborgen.');
    $this->assertSame(['Offen'], $this->titles('unbeantwortet', 'A'));
    $this->assertSame(['Gelöst'], $this->titles('geloest'));
    $this->assertSame('Viel los', $this->titles('top')[0]);
    $this->assertEqualsCanonicalizing(['Offen', 'Gelöst'], $this->titles('neu', 'A'));
  }

  public function testRowCarriesRepliesSolvedAndAuthor(): void {
    $q = $this->question('Mit Antwort', 'A');
    $a = $this->answer($q, $this->bob);
    $this->container->get('dc_community.accepted_answer')->accept($q, $a, $this->alice);
    $row = $this->container->get('dc_forum.topics')->list('neu', NULL, 0)['rows'][0];
    $this->assertSame(1, $row['replies']);
    $this->assertTrue($row['solved']);
    $this->assertSame('alice', $row['author']);
    $this->assertSame('Kat A', $row['category']);
  }

  public function testPaging(): void {
    foreach (range(1, 25) as $i) { $this->question("Frage $i", 'A'); }
    $topics = $this->container->get('dc_forum.topics');
    $p0 = $topics->list('neu', NULL, 0);
    $p1 = $topics->list('neu', NULL, 1);
    $this->assertCount(20, $p0['rows']);
    $this->assertTrue($p0['has_more']);
    $this->assertCount(5, $p1['rows']);
    $this->assertFalse($p1['has_more']);
  }

  public function testCategoryCountsIgnoreDrafts(): void {
    $this->question('1', 'A'); $this->question('2', 'A'); $this->question('3', 'B');
    $this->question('Entwurf', 'B', NULL, FALSE);
    $counts = array_column($this->container->get('dc_forum.categories')->all(), 'count', 'label');
    $this->assertSame(2, $counts['Kat A']);
    $this->assertSame(1, $counts['Kat B']);
  }

  public function testListRendersTopicRowsAndFilterTabs(): void {
    $this->question('Sichtbare Frage', 'A');
    $this->container->get('current_user')->setAccount(User::getAnonymousUser());
    $request = $this->requestWithSession(Request::create('/fragen', 'GET', ['f' => 'unbeantwortet']));
    $this->container->get('request_stack')->push($request);
    $build = ForumController::create($this->container)->list();
    $html = (string) $this->container->get('renderer')->renderRoot($build);
    $this->assertStringContainsString('Sichtbare Frage', $html);
    $this->assertStringContainsString('topic-row', $html);
    $this->assertStringContainsString('Unbeantwortet', $html);
    $this->assertStringNotContainsString('Frage stellen', $html, 'Anonyme dürfen keine Fragen stellen.');
  }

  public function testAskButtonOnlyWithPermission(): void {
    $this->container->get('current_user')->setAccount($this->alice);
    $this->container->get('request_stack')->push($this->requestWithSession(Request::create('/fragen')));
    $html = (string) $this->container->get('renderer')->renderRoot(ForumController::create($this->container)->list());
    $this->assertStringContainsString('Frage stellen', $html);
    $this->assertStringContainsString('Hier ist noch nichts', $html);
  }

  public function testWrongVocabularyTermIs404(): void {
    $tag = Term::create(['vid' => 'categories', 'name' => 'X']);
    $tag->save();
    $this->assertInstanceOf(ForumController::class, ForumController::create($this->container));
    $other = $this->createMock(\Drupal\taxonomy\TermInterface::class);
    $other->method('bundle')->willReturn('tags');
    $this->expectException(NotFoundHttpException::class);
    ForumController::create($this->container)->category($other);
  }

  public function testInstallHookCreatesCategoriesAndFrontPage(): void {
    $this->container->get('module_handler')->loadInclude('dc_forum', 'install');
    dc_forum_install();
    $names = array_map(fn ($t) => $t->label(), Term::loadMultiple());
    $this->assertContains('Allgemeine Fragen', $names);
    $this->assertSame('/fragen', $this->config('system.site')->get('page.front'));
    $this->assertTrue(Role::load('authenticated')->hasPermission('create question content'));
    $this->assertTrue(Role::load('authenticated')->hasPermission('vote on answers'));
    $this->assertTrue(Role::load('authenticated')->hasPermission('accept answers'));
    $this->assertFalse(Role::load('anonymous')->hasPermission('create question content'));
    $this->assertFalse(Role::load('anonymous')->hasPermission('vote on answers'));
  }

  /**
   * Barrierefreiheit: genau eine H1. Auf Fragenseiten steht sie im Beitrag, sonst im Titel-Block.
   */
  public function testPageTitleBlockIsHiddenOnlyOnQuestionPages(): void {
    $block = $this->createMock(\Drupal\block\BlockInterface::class);
    $block->method('getPluginId')->willReturn('page_title_block');
    $account = $this->createMock(\Drupal\Core\Session\AccountInterface::class);
    $check = function (string $route, ?string $bundle) use ($block, $account) {
      $node = $bundle === NULL ? NULL : $this->createConfiguredMock(\Drupal\node\NodeInterface::class, ['bundle' => $bundle, 'id' => 1]);
      $match = $this->createMock(\Drupal\Core\Routing\RouteMatchInterface::class);
      $match->method('getRouteName')->willReturn($route);
      $match->method('getParameter')->willReturn($node);
      return (new \Drupal\dc_forum\Hook\BlockHooks($match))->blockAccess($block, 'view', $account);
    };
    $this->assertTrue($check('entity.node.canonical', 'question')->isForbidden(), 'Fragenseite: Titel-Block aus');
    $this->assertFalse($check('entity.node.canonical', 'faq')->isForbidden());
    $this->assertFalse($check('user.login', NULL)->isForbidden(), 'Anmeldung braucht den Titel-Block');
    $this->assertTrue($check('dc_forum.list', NULL)->isForbidden(), 'Fragenliste: Titel steht im Kopfbereich');
    $this->assertFalse($check('dc_forum.category', NULL)->isForbidden(), 'Kategorieseite braucht den Titel-Block');
  }

  /**
   * Hilfsmethode: Baum P > (C1, C2) plus die beiden Wurzeln aus setUp().
   */
  private function tree(): void {
    $p = Term::create(['vid' => 'categories', 'name' => 'Eltern', 'weight' => -10, 'parent' => [0]]);
    $p->save();
    $this->cat['P'] = (int) $p->id();
    foreach (['C1' => -2, 'C2' => -1] as $name => $w) {
      $c = Term::create(['vid' => 'categories', 'name' => "Kind $name", 'weight' => $w, 'parent' => [$p->id()]]);
      $c->save();
      $this->cat[$name] = (int) $c->id();
    }
  }

  public function testCategoryTreeHasDepthOrderAndAggregatedCounts(): void {
    $this->tree();
    $this->question('k1', 'C1'); $this->question('k2', 'C1'); $this->question('e', 'P'); $this->question('a', 'A');
    $this->question('Entwurf', 'C2', NULL, FALSE);
    $all = $this->container->get('dc_forum.categories')->all();
    $labels = array_column($all, 'label');
    $this->assertSame(['Eltern', 'Kind C1', 'Kind C2'], array_slice($labels, 0, 3), 'Eltern vor ihren Kindern, Kinder nach Gewicht.');
    $by = array_column($all, NULL, 'label');
    $this->assertSame(0, $by['Eltern']['depth']);
    $this->assertSame(1, $by['Kind C1']['depth']);
    $this->assertSame($this->cat['P'], $by['Kind C1']['parent']);
    $this->assertSame(3, $by['Eltern']['count'], 'Eltern zählt eigene Fragen und die der Kinder (Entwurf nicht).');
    $this->assertSame(2, $by['Kind C1']['count']);
    $this->assertSame(0, $by['Kind C2']['count']);
    $this->assertSame(1, $by['Kat A']['count']);
  }

  public function testParentCategoryListsQuestionsOfSubcategories(): void {
    $this->tree();
    $this->question('im Kind', 'C1'); $this->question('im Eltern', 'P'); $this->question('woanders', 'A');
    $this->assertEqualsCanonicalizing(['im Kind', 'im Eltern'], $this->titles('neu', 'P'));
    $this->assertSame(['im Kind'], $this->titles('neu', 'C1'), 'Ein Kind zeigt nur sich selbst.');
  }

  public function testSyncBuildsTreeKeepsExistingIdsAndEditorChanges(): void {
    $this->container->get('module_handler')->loadInclude('dc_forum', 'install');
    // Bestehende Kategorie von früher: flach, gleiche ID soll erhalten bleiben.
    $old = Term::create(['vid' => 'categories', 'name' => 'Modul-Entwicklung']);
    $old->save();
    $oldId = (int) $old->id();

    $created = dc_forum_sync_categories();
    $this->assertGreaterThan(5, $created);
    $by = [];
    foreach (Term::loadMultiple() as $t) {
      $by[$t->label()] = $t;
    }
    $this->assertSame($oldId, (int) $by['Modul-Entwicklung']->id(), 'ID bleibt, Fragen bleiben zugeordnet.');
    $this->assertSame((int) $by['Module']->id(), (int) $by['Modul-Entwicklung']->get('parent')->target_id);
    foreach (['Views', 'Modulsuche'] as $child) {
      $this->assertSame((int) $by['Module']->id(), (int) $by[$child]->get('parent')->target_id, $child);
    }
    $this->assertSame((int) $by['Community']->id(), (int) $by['Marketing']->get('parent')->target_id);
    $this->assertSame(0, (int) $by['Anfängerfragen']->get('parent')->target_id);
    $this->assertSame(0, (int) $by['Drupal Jobs']->get('parent')->target_id);
    $this->assertSame((int) $by['Community']->id(), (int) $by['Das Handbuch auf Drupal Center']->get('parent')->target_id);
    $this->assertNotEmpty($by['Views']->getDescription());

    // Redaktionelle Änderung der Beschreibung bleibt beim nächsten Lauf erhalten; zweiter Lauf legt nichts neu an.
    $by['Views']->set('description', ['value' => 'Eigener Text'])->save();
    $this->assertSame(0, dc_forum_sync_categories());
    $this->assertSame('Eigener Text', Term::load((int) $by['Views']->id())->getDescription());
  }

  public function testCategoryPageShowsDescriptionAsPlainText(): void {
    $t = Term::create(['vid' => 'categories', 'name' => 'Mit Text', 'description' => ['value' => 'Hilfe <b>fett</b> & mehr']]);
    $t->save();
    $this->container->get('current_user')->setAccount(User::getAnonymousUser());
    $this->container->get('request_stack')->push($this->requestWithSession(Request::create('/kategorie/' . $t->id())));
    $html = (string) $this->container->get('renderer')->renderRoot(ForumController::create($this->container)->category($t));
    $this->assertStringContainsString('dc-category-description', $html);
    $this->assertStringContainsString('Hilfe &lt;b&gt;fett&lt;/b&gt; &amp; mehr', $html, 'Beschreibung wird als Text ausgegeben, nicht als HTML.');
    $this->assertStringNotContainsString('<b>fett</b>', $html);
  }

  private function versioned(string $title, string $cat, ?string $version): Node {
    $n = Node::create([
      'type' => 'question', 'title' => $title, 'uid' => $this->alice->id(), 'status' => 1,
      'field_category' => $this->cat[$cat], 'field_question_body' => ['value' => 'x', 'format' => 'forum_html'],
      'field_drupal_version' => $version,
    ]);
    $n->save();
    return $n;
  }

  private function listHtml(string $uri, array $query): string {
    $this->container->get('current_user')->setAccount(User::getAnonymousUser());
    $this->container->get('request_stack')->push($this->requestWithSession(Request::create($uri, 'GET', $query)));
    return (string) $this->container->get('renderer')->renderRoot(ForumController::create($this->container)->list());
  }

  public function testVersionsComeFromFieldConfig(): void {
    $all = $this->container->get('dc_forum.versions')->all();
    $this->assertSame(['12', '11', '10', '9', '8', '7', 'older'], array_map('strval', array_keys($all)));
    $this->assertSame('Drupal 10 (Support beendet)', $all['10']);
    $v = $this->container->get('dc_forum.versions');
    $this->assertTrue($v->isValid('11'));
    $this->assertTrue($v->isValid('12'));
    $this->assertFalse($v->isValid(''));
    $this->assertFalse($v->isValid('13'));
    $this->assertSame('', $v->label('13'));
  }

  public function testVersionFilterCombinesWithCategoryAndFilter(): void {
    $this->versioned('a10', 'A', '10');
    $this->versioned('a11', 'A', '11');
    $this->versioned('b10', 'B', '10');
    $this->versioned('ohne', 'A', NULL);
    $topics = $this->container->get('dc_forum.topics');
    $this->container->get('current_user')->setAccount(User::getAnonymousUser());
    $titles = static fn (array $r) => array_column($r['rows'], 'title');
    $this->assertEqualsCanonicalizing(['a10', 'b10'], $titles($topics->list('neu', NULL, 0, 20, '10')));
    $this->assertSame(['a10'], $titles($topics->list('neu', $this->cat['A'], 0, 20, '10')));
    $this->assertEqualsCanonicalizing(['a10', 'a11', 'b10', 'ohne'], $titles($topics->list('neu', NULL, 0, 20, NULL)));
    $this->assertEqualsCanonicalizing(['a10', 'a11', 'b10', 'ohne'], $titles($topics->list('neu', NULL, 0, 20, '')), 'Leer heißt: kein Filter.');
    $this->assertSame([], $titles($topics->list('neu', NULL, 0, 20, '7')));
    $rows = array_column($topics->list('neu', NULL, 0)['rows'], 'version', 'title');
    $this->assertSame('10', $rows['a10']);
    $this->assertSame('', $rows['ohne']);
  }

  public function testListShowsVersionTagAndTabsKeepFilters(): void {
    $this->versioned('Alt', 'A', '7');
    $this->versioned('Neu', 'A', '10');
    $html = $this->listHtml('/fragen', ['f' => 'unbeantwortet', 'v' => '10']);
    $this->assertStringContainsString('Neu', $html);
    $this->assertStringNotContainsString('Alt', $html, 'Filter nach Version blendet andere aus.');
    $this->assertStringContainsString('topic-row__tag', $html);
    $this->assertStringContainsString('Nach Drupal-Version filtern', $html);
    $this->assertStringContainsString('Alle Versionen', $html);
    // Versionsumschalter behält den Filter, Filterumschalter behält die Version.
    $this->assertMatchesRegularExpression('~href="[^"]*f=unbeantwortet[^"]*v=12|href="[^"]*v=12[^"]*f=unbeantwortet~', $html);
    $this->assertMatchesRegularExpression('~href="[^"]*(f=geloest[^"]*v=10|v=10[^"]*f=geloest)~', $html);
  }

  public function testUnknownVersionParameterIsIgnored(): void {
    $this->versioned('Sichtbar', 'A', '10');
    foreach (['abc', '13', "10' OR 1=1"] as $bad) {
      $this->assertStringContainsString('Sichtbar', $this->listHtml('/fragen', ['v' => $bad]), $bad);
    }
    $this->assertStringContainsString('Sichtbar', $this->listHtml('/fragen', ['v' => ['x']]), 'Array als Parameter wird ignoriert.');
  }

  public function testQuestionPageShowsVersion(): void {
    $with = $this->versioned('Mit Version', 'A', '9');
    $without = $this->versioned('Ohne Version', 'A', NULL);
    $this->container->get('current_user')->setAccount(User::getAnonymousUser());
    $render = fn (Node $n) => (string) $this->container->get('renderer')->renderRoot(
      $this->container->get('entity_type.manager')->getViewBuilder('node')->view($n, 'full')
    );
    $this->assertStringContainsString('Drupal 9 (Support beendet)', $render($with));
    $this->assertStringNotContainsString('Drupal 9', $render($without));
  }

  public function testUpdateAddsFieldToExistingSiteAndIsRepeatable(): void {
    $this->container->get('module_handler')->loadInclude('dc_forum', 'install');
    \Drupal\field\Entity\FieldConfig::loadByName('node', 'question', 'field_drupal_version')->delete();
    // Das letzte Feld zu löschen entfernt auch den Speicher.
    \Drupal::service(\Drupal\Core\Field\FieldPurger::class)->purgeBatch(10);
    $this->assertNull(\Drupal\field\Entity\FieldStorageConfig::loadByName('node', 'field_drupal_version'));
    $this->assertSame([], $this->container->get('dc_forum.versions')->all());

    dc_forum_update_10002();
    $this->assertNotNull(\Drupal\field\Entity\FieldConfig::loadByName('node', 'question', 'field_drupal_version'));
    $this->assertCount(7, $this->container->get('dc_forum.versions')->all());
    $form = \Drupal\Core\Entity\Entity\EntityFormDisplay::load('node.question.default');
    $this->assertNotNull($form->getComponent('field_drupal_version'));
    $this->assertSame(3, $form->getComponent('field_question_body')['weight']);
    $this->assertNotNull(\Drupal\Core\Entity\Entity\EntityViewDisplay::load('node.question.default')->getComponent('field_drupal_version'));
    dc_forum_update_10002();
    $this->assertCount(7, $this->container->get('dc_forum.versions')->all(), 'Zweiter Lauf ändert nichts.');
  }

  private function listAs(?User $user, array $query = []): string {
    $this->container->get('current_user')->setAccount($user ?? User::getAnonymousUser());
    $this->container->get('request_stack')->push($this->requestWithSession(Request::create('/fragen', 'GET', $query)));
    return (string) $this->container->get('renderer')->renderRoot(ForumController::create($this->container)->list());
  }

  public function testStatsCountOnlyPublishedAndSolved(): void {
    $solved = $this->question('Gelöst', 'A');
    $this->question('Offen', 'A');
    $this->question('Entwurf', 'A', NULL, FALSE);
    $good = $this->answer($solved, $this->bob);
    $this->answer($solved, $this->bob)->setUnpublished()->save();
    $this->container->get('dc_community.accepted_answer')->accept($solved, $good, $this->alice);
    $draft = Node::load((int) array_key_last(Node::loadMultiple()));
    $this->answer($draft, $this->bob);
    $this->assertSame(['questions' => 2, 'answers' => 1, 'solved' => 1], $this->container->get('dc_forum.stats')->summary());
  }

  public function testHeroShowsTitleLeadStatsAndAccountActionsForAnonymous(): void {
    $solved = $this->question('Gelöst', 'A');
    $this->question('Offen', 'B');
    $this->container->get('dc_community.accepted_answer')->accept($solved, $this->answer($solved, $this->bob), $this->alice);
    $this->config('user.settings')->set('register', 'visitors_admin_approval')->save();
    $html = $this->listAs(NULL);
    $this->assertSame(1, substr_count($html, '<h1'), 'Genau eine H1.');
    $this->assertStringContainsString('Drupal-Fragen, auf Deutsch beantwortet', $html);
    $this->assertStringContainsString('hero__lead', $html);
    $this->assertMatchesRegularExpression('~<dt>Fragen</dt>\s*<dd>2</dd>~', $html);
    $this->assertMatchesRegularExpression('~<dt>Antwort</dt>\s*<dd>1</dd>~', $html);
    $this->assertMatchesRegularExpression('~<dt>gelöst</dt>\s*<dd>1</dd>~', $html);
    $this->assertStringContainsString('Registrieren', $html);
    $this->assertStringContainsString('Anmelden', $html);
    $this->assertStringNotContainsString('Frage stellen', $html);
  }

  public function testHeroWithoutRegistrationOffersOnlyLogin(): void {
    $this->config('user.settings')->set('register', 'admin_only')->save();
    $html = $this->listAs(NULL);
    $this->assertStringNotContainsString('Registrieren', $html);
    $this->assertStringContainsString('Anmelden', $html);
  }

  public function testHeroHasSingleAskButtonForMembersAndNoStatsWhenEmpty(): void {
    $html = $this->listAs($this->alice);
    $this->assertSame(1, substr_count($html, 'Frage stellen'), 'Eine Aktion, keine doppelte Schaltfläche.');
    $this->assertStringContainsString('hero__lead', $html);
    $this->assertStringNotContainsString('hero__stats', $html, 'Ohne Fragen keine Nullen anzeigen.');
  }

  public function testHeroIsCompactWithFiltersAndPages(): void {
    $this->question('Offen', 'A');
    foreach ([['f' => 'unbeantwortet'], ['page' => 1], ['v' => '10']] as $q) {
      $html = $this->listAs($this->alice, $q);
      $this->assertStringContainsString('hero--compact', $html, json_encode($q));
      $this->assertStringNotContainsString('hero__lead', $html);
      $this->assertStringNotContainsString('hero__stats', $html);
      $this->assertSame(1, substr_count($html, '<h1'));
      $this->assertSame(1, substr_count($html, 'Frage stellen'));
    }
  }

  public function testCategoryPageHasNoHeroButKeepsAskButton(): void {
    $term = Term::load($this->cat['A']);
    $this->container->get('current_user')->setAccount($this->alice);
    $this->container->get('request_stack')->push($this->requestWithSession(Request::create('/kategorie/' . $term->id())));
    $html = (string) $this->container->get('renderer')->renderRoot(ForumController::create($this->container)->category($term));
    $this->assertStringNotContainsString('class="hero', $html);
    $this->assertSame(1, substr_count($html, 'Frage stellen'));
  }

  public function testThemeDeclaresNavigationRegionsAndMenuBlocks(): void {
    $regions = \Drupal::service('extension.list.theme')->get('dc_theme')->info['regions'];
    $this->assertArrayHasKey('primary_menu', $regions);
    $this->assertArrayHasKey('secondary_menu', $regions);
    $main = \Drupal\block\Entity\Block::load('dc_theme_main_menu');
    $account = \Drupal\block\Entity\Block::load('dc_theme_account_menu');
    $this->assertSame('primary_menu', $main->getRegion());
    $this->assertSame('system_menu_block:main', $main->getPluginId());
    $this->assertSame('secondary_menu', $account->getRegion());
    $this->assertSame('system_menu_block:account', $account->getPluginId());
    $this->assertSame('dc_theme', $main->getTheme());
  }

  public function testThemeUpdateAddsMenuBlocksToExistingSiteAndKeepsMovedOnes(): void {
    $this->container->get('module_handler')->loadInclude('dc_forum', 'install');
    \Drupal\block\Entity\Block::load('dc_theme_main_menu')->delete();
    $moved = \Drupal\block\Entity\Block::load('dc_theme_account_menu');
    $moved->setRegion('footer')->save();
    dc_forum_update_10003();
    $this->assertSame('primary_menu', \Drupal\block\Entity\Block::load('dc_theme_main_menu')->getRegion());
    $this->assertSame('footer', \Drupal\block\Entity\Block::load('dc_theme_account_menu')->getRegion(), 'Vom Team verschobener Block bleibt.');
    dc_forum_update_10003();
    $this->assertCount(2, \Drupal\block\Entity\Block::loadMultiple(['dc_theme_main_menu', 'dc_theme_account_menu']));
  }

  public function testOnlySupportedVersionsAreOffered(): void {
    $v = $this->container->get('dc_forum.versions');
    $this->assertSame(['12', '11'], array_map('strval', array_keys($v->supported())));
    $this->assertTrue($v->isSupported('11'));
    $this->assertFalse($v->isSupported('10'));
    $this->assertFalse($v->isSupported('older'));
    $this->assertFalse($v->isSupported('13'), 'Unbekannt ist nicht unterstützt.');
  }

  private function versionTabs(string $html): string {
    $this->assertSame(1, preg_match('~<nav class="topic-tabs" aria-label="Nach Drupal-Version filtern">(.*?)</nav>~s', $html, $m));
    return $m[1];
  }

  public function testVersionTabsListOnlySupportedVersionsUnlessAnOlderOneIsChosen(): void {
    $this->versioned('Alt', 'A', '10');
    $this->versioned('Neu', 'A', '12');
    $tabs = $this->versionTabs($this->listHtml('/fragen', []));
    foreach (['Alle Versionen', 'Drupal 12', 'Drupal 11'] as $label) {
      $this->assertStringContainsString($label, $tabs);
    }
    $this->assertStringNotContainsString('Drupal 10', $tabs);
    $this->assertStringNotContainsString('Support beendet', $tabs);
    $this->assertMatchesRegularExpression('~Drupal 11.*Drupal 12|Drupal 12.*Drupal 11~s', $tabs);
    $this->assertLessThan(strpos($tabs, 'Drupal 11'), strpos($tabs, 'Drupal 12'), 'Neueste zuerst.');
    $older = $this->versionTabs($this->listHtml('/fragen', ['v' => '10']));
    $this->assertStringContainsString('Drupal 10 (Support beendet)', $older, 'Gewählter älterer Filter bleibt sichtbar.');
    $this->assertMatchesRegularExpression('~is-active"[^>]*>Drupal 10~', $older);
    $this->assertStringContainsString('Alt', $this->listHtml('/fragen', ['v' => '10']), 'Alte Fragen bleiben auffindbar.');
  }

  public function testFormOffersOnlySupportedVersionsButKeepsCurrentOlderValue(): void {
    $hook = new \Drupal\dc_forum\Hook\VersionHooks($this->container->get('dc_forum.versions'));
    $field = \Drupal\field\Entity\FieldConfig::loadByName('node', 'question', 'field_drupal_version');
    $all = ['_none' => '- Keine -', '12' => 'Drupal 12', '11' => 'Drupal 11', '10' => 'Drupal 10 (Support beendet)', 'older' => 'Älter'];
    $options = $all;
    $hook->optionsListAlter($options, ['fieldDefinition' => $field, 'entity' => NULL]);
    $this->assertSame(['_none', '12', '11'], array_map('strval', array_keys($options)), 'Neue Frage: nur 11, 12 und neuer; "keine Angabe" bleibt.');
    $old = $this->versioned('Alte Frage', 'A', '10');
    $options = $all;
    $hook->optionsListAlter($options, ['fieldDefinition' => $field, 'entity' => $old]);
    $this->assertArrayHasKey('10', $options, 'Bestehende Frage behält ihren Wert bearbeitbar.');
    $this->assertArrayNotHasKey('older', $options);
    $other = ['x' => 'y'];
    $hook->optionsListAlter($other, ['fieldDefinition' => \Drupal\field\Entity\FieldConfig::loadByName('node', 'question', 'field_question_body'), 'entity' => NULL]);
    $this->assertSame(['x' => 'y'], $other, 'Andere Felder bleiben unberührt.');
  }

  public function testUpdateAddsDrupal12AndMarksOlderVersionsAndIsRepeatable(): void {
    $this->container->get('module_handler')->loadInclude('dc_forum', 'install');
    $storage = \Drupal\field\Entity\FieldStorageConfig::loadByName('node', 'field_drupal_version');
    $storage->setSetting('allowed_values', [
      '11' => 'Drupal 11', '10' => 'Drupal 10', '9' => 'Drupal 9', '8' => 'Drupal 8', '7' => 'Drupal 7', 'older' => 'Älter als Drupal 7',
    ])->save();
    dc_forum_update_10004();
    $all = $this->container->get('dc_forum.versions')->all();
    $this->assertSame(['12', '11', '10', '9', '8', '7', 'older'], array_map('strval', array_keys($all)));
    $this->assertSame('Drupal 12', $all['12']);
    $this->assertSame('Drupal 11', $all['11']);
    $this->assertSame('Drupal 7 (Support beendet)', $all['7']);
    $this->assertSame('Älter als Drupal 7 (Support beendet)', $all['older']);
    dc_forum_update_10004();
    $this->assertSame($all, $this->container->get('dc_forum.versions')->all(), 'Zweiter Lauf ändert nichts.');
  }

  public function testUpdateAddsEditorToForumFormatAndSwitchesFormsToFrontendTheme(): void {
    $this->container->get('module_handler')->loadInclude('dc_forum', 'install');
    $this->config('node.settings')->set('use_admin_theme', TRUE)->save();
    $editor = \Drupal\editor\Entity\Editor::load('forum_html');
    if ($editor) {
      $editor->delete();
    }
    $format = \Drupal\filter\Entity\FilterFormat::load('forum_html');
    $filters = $format->get('filters');
    $filters['filter_html']['settings']['allowed_html'] = '<a href> <code> <pre> <p>';
    $format->set('filters', $filters)->save();

    $this->assertStringContainsString('Editor angelegt', dc_forum_apply_editor_and_theme());
    $this->assertNotNull(\Drupal\editor\Entity\Editor::load('forum_html'));
    $this->assertFalse((bool) $this->config('node.settings')->get('use_admin_theme'));
    $allowed = \Drupal\filter\Entity\FilterFormat::load('forum_html')->get('filters')['filter_html']['settings']['allowed_html'];
    $this->assertStringContainsString('<code class="language-*">', $allowed);
    $this->assertSame('Nichts zu tun.', dc_forum_apply_editor_and_theme(), 'Wiederholbar.');
    $items = \Drupal\editor\Entity\Editor::load('forum_html')->getSettings()['toolbar']['items'];
    $this->assertContains('codeBlock', $items);
    $languages = array_column(\Drupal\editor\Entity\Editor::load('forum_html')->getSettings()['plugins']['ckeditor5_codeBlock']['languages'], 'language');
    foreach (['php', 'twig', 'yaml', 'bash', 'sql', 'apache', 'nginx', 'diff'] as $language) {
      $this->assertContains($language, $languages, $language);
    }
    $this->assertContains('bold', $items);
  }

  public function testCategoryOverviewShowsCardsWithSubcategoriesCountsAndImageField(): void {
    $this->container->get('module_handler')->loadInclude('dc_forum', 'install');
    $this->assertStringContainsString('Feld angelegt', dc_forum_apply_category_image());
    $this->assertSame('Nichts zu tun.', dc_forum_apply_category_image(), 'Wiederholbar.');
    $this->assertNotNull(\Drupal\image\Entity\ImageStyle::load('dc_category_card'));
    $this->assertNotNull(\Drupal\field\Entity\FieldConfig::loadByName('taxonomy_term', 'categories', 'field_category_image'));
    $parent = Term::load($this->cat['A']);
    $parent->set('description', ['value' => 'Alles zu Modulen', 'format' => 'plain_text'])->save();
    $child = Term::create(['vid' => 'categories', 'name' => 'Unterthema', 'parent' => [$this->cat['A']]]);
    $child->save();
    $this->question('Eine Frage', 'A');
    $this->container->get('current_user')->setAccount(User::getAnonymousUser());
    $html = (string) $this->container->get('renderer')->renderRoot(ForumController::create($this->container)->categories());
    $this->assertStringContainsString('Kat A', $html);
    $this->assertStringContainsString('Kat B', $html);
    $this->assertStringContainsString('Alles zu Modulen', $html);
    $this->assertStringContainsString('1 Frage', $html);
    $this->assertStringContainsString('0 Fragen', $html);
    $this->assertStringContainsString('Unterthema', $html);
    $this->assertSame(2, substr_count($html, 'class="category-card '), 'Nur Hauptkategorien als Karten, Unterkategorien als Links.');
    $this->assertStringContainsString('category-card__initial', $html, 'Ohne Bild: farbige Grafik mit Anfangsbuchstabe.');
    $this->assertStringContainsString('/kategorie/' . $this->cat['A'], $html);
  }

  public function testFencedCodeGetsLanguageFromFenceOrFirstLine(): void {
    $convert = static fn (string $html): string => \Drupal\dc_forum\Plugin\Filter\FencedCode::convert($html);
    // Zaun in getrennten Absätzen (wie ihn der Editor beim Tippen von ```php erzeugt).
    $this->assertSame('<pre><code class="language-php">$a = 1;' . "\n" . 'echo $a;</code></pre>', $convert('<p>```php</p><p>$a = 1;</p><p>echo $a;</p><p>```</p>'));
    // Zaun in einem Absatz mit Zeilenumbrüchen.
    $this->assertSame('<pre><code class="language-yaml">a: 1</code></pre>', $convert('<p>```yml<br>a: 1<br>```</p>'));
    // Codeblock aus dem Editor, Sprache steht in der ersten Zeile.
    $this->assertSame('<pre><code class="language-nginx">server {}</code></pre>', $convert('<pre><code class="language-plaintext">nginx' . "\n" . 'server {}</code></pre>'));
    $this->assertSame('<pre><code class="language-javascript">let a;</code></pre>', $convert('<pre><code>js<br>let a;</code></pre>'));
    // Unverändert: gewählte Sprache, unbekanntes Wort in Zeile 1, Block ohne Text danach, ganz ohne Block.
    $keep = '<pre><code class="language-css">php' . "\n" . 'a{}</code></pre>';
    $this->assertSame($keep, $convert($keep));
    $plain = '<pre><code class="language-plaintext">hallo' . "\n" . 'welt</code></pre>';
    $this->assertSame($plain, $convert($plain));
    $this->assertSame('<pre><code>php</code></pre>', $convert('<pre><code>php</code></pre>'));
    $this->assertSame('<p>Text mit `code`</p>', $convert('<p>Text mit `code`</p>'));
    // Unbekannte Sprache im Zaun: Block ohne Klasse, kein Absturz.
    $this->assertSame('<pre><code>x</code></pre>', $convert('<p>```klingonisch</p><p>x</p><p>```</p>'));
    // Im echten Textformat: Klasse bleibt durch die HTML-Prüfung erhalten, Skript nicht.
    $build = ['#type' => 'processed_text', '#text' => '<p>```php</p><p>echo 1;</p><p>```</p><script>x</script>', '#format' => 'forum_html'];
    $out = (string) \Drupal::service('renderer')->renderRoot($build);
    $this->assertStringContainsString('<code class="language-php">echo 1;</code>', $out);
    $this->assertStringNotContainsString('<script', $out);
  }

}
