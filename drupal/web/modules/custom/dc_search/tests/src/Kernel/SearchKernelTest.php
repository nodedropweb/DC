<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_search\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\search_api\Entity\Index;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel-Test: Der Suchindex nimmt Handbuch-Beiträge auf (ADR-0030, ADR-0052).
 */
#[Group('dc_search')]
#[RunTestsInSeparateProcesses]
final class SearchKernelTest extends KernelTestBase {

  protected static $modules = [
    'system', 'user', 'field', 'text', 'filter', 'node', 'options', 'link', 'comment', 'block', 'path_alias', 'file', 'image',
    'views', 'search_api', 'search_api_db', 'votingapi', 'editor', 'ckeditor5', 'ckeditor5_fullscreen', 'klaro',
    'taxonomy', 'dc_community', 'dc_profile', 'dc_forum', 'dc_faq', 'dc_handbook', 'dc_search',
  ];

  protected function setUp(): void {
    // Die mitgelieferte Ansicht trägt Felder, die ihr Schema nicht kennt (seit ADR-0030, im Betrieb unauffällig).
    // Zuweisung statt Neudeklaration: Drupal 12 typisiert die Eigenschaft, Drupal 11 nicht.
    $this->strictConfigSchema = FALSE;
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('file');
    $this->installEntitySchema('path_alias');
    $this->installEntitySchema('node');
    $this->installEntitySchema('comment');
    $this->installEntitySchema('taxonomy_term');
    $this->installEntitySchema('vote');
    $this->installEntitySchema('vote_result');
    $this->installEntitySchema('search_api_task');
    $this->installSchema('comment', ['comment_entity_statistics']);
    $this->installSchema('node', ['node_access']);
    $this->installSchema('file', ['file_usage']);
    $this->installSchema('user', ['users_data']);
    $this->installSchema('search_api', ['search_api_item']);
    $this->installSchema('dc_community', ['dc_badge_award', 'dc_user_project']);
    $this->installConfig(['system', 'node', 'filter', 'comment', 'taxonomy', 'votingapi', 'klaro', 'search_api', 'dc_community', 'dc_profile', 'dc_forum', 'dc_faq', 'dc_handbook', 'dc_search']);
    User::create(['name' => 'root', 'status' => 1])->save();
    Role::create(['id' => 'authenticated', 'label' => 'Angemeldet'])->save();
    Role::create(['id' => 'anonymous', 'label' => 'Anonym'])->save();
    Role::load('anonymous')->grantPermission('access content')->save();
  }

  private function guide(string $title, string $summary, string $body, bool $published = TRUE): Node {
    $author = User::create(['name' => 'autor' . $title, 'status' => 1, 'mail' => 'a' . random_int(1, 99999) . '@example.invalid']);
    $author->save();
    $node = Node::create([
      'type' => 'guide', 'title' => $title, 'uid' => $author->id(), 'status' => $published ? 1 : 0,
      'field_guide_topic' => 'theming', 'field_guide_summary' => $summary,
      'field_guide_body' => ['value' => $body, 'format' => 'plain_text'],
    ]);
    $node->save();
    return $node;
  }

  /**
   * Sucht als Gast und gibt die gefundenen Titel zurück.
   *
   * @return string[]
   */
  private function search(string $keys): array {
    $this->container->get('current_user')->setAccount(User::getAnonymousUser());
    $index = Index::load('dc_content');
    $query = $index->query();
    $query->keys($keys);
    $titles = [];
    foreach ($query->execute()->getResultItems() as $item) {
      $titles[] = (string) $item->getOriginalObject()->getValue()->label();
    }
    sort($titles);
    return $titles;
  }

  public function testIndexCoversGuidesAndTheirFields(): void {
    $index = Index::load('dc_content');
    $this->assertContains('guide', $index->getDatasource('entity:node')->getConfiguration()['bundles']['selected']);
    $this->assertArrayHasKey('guide_summary', $index->getFields());
    $this->assertArrayHasKey('guide_body', $index->getFields());
  }

  public function testPublishedGuidesAreFoundBySummaryAndBodyButDraftsAreNot(): void {
    $this->guide('Theme bauen', 'So entsteht ein eigenes Layout.', 'Mit Twig und Bibliotheken.');
    $this->guide('Blockplatzierung', 'Kurz.', 'Der Zebrastreifen Trick für Regionen.');
    $this->guide('Entwurf', 'Geheimer Kolibri.', 'Noch nicht freigegeben Kolibri.', FALSE);
    Index::load('dc_content')->indexItems();
    $this->assertSame(['Theme bauen'], $this->search('Layout'));
    $this->assertSame(['Blockplatzierung'], $this->search('Zebrastreifen'));
    $this->assertSame([], $this->search('Kolibri'), 'Unveröffentlichte Beiträge bleiben außerhalb der Suche.');
  }

  public function testUpdateAddsGuidesToAnOldIndexAndView(): void {
    $index = Index::load('dc_content');
    $index->set('datasource_settings', ['entity:node' => ['bundles' => ['default' => FALSE, 'selected' => ['faq', 'question']], 'languages' => ['default' => TRUE, 'selected' => []]]]);
    $fields = $index->get('field_settings');
    unset($fields['guide_body'], $fields['guide_summary']);
    $index->set('field_settings', $fields);
    $index->save();
    $this->container->get('module_handler')->loadInclude('dc_search', 'install');
    $this->assertStringContainsString('Index und Ansicht', dc_search_update_10001());
    $index = Index::load('dc_content');
    $this->assertContains('guide', $index->getDatasource('entity:node')->getConfiguration()['bundles']['selected']);
    $this->assertArrayHasKey('guide_body', $index->getFields());
    $view = \Drupal\views\Entity\View::load('dc_suche');
    $fulltext = $view->getDisplay('default')['display_options']['filters']['search_api_fulltext']['fields'];
    $this->assertContains('guide_body', $fulltext);
    $this->assertContains('guide_summary', $fulltext);
  }

  public function testResultListShowsTheKindOfHit(): void {
    $display = \Drupal\views\Entity\View::load('dc_suche')->getDisplay('default')['display_options']['fields'];
    $this->assertSame('dc-search__kind', $display['type']['element_class']);
    $this->assertSame(['type', 'title', 'search_api_excerpt'], array_keys($display), 'Art steht vor dem Titel.');
  }

  public function testUpdateAddsTheKindToAnOldView(): void {
    $view = \Drupal\views\Entity\View::load('dc_suche');
    $display = $view->get('display');
    unset($display['default']['display_options']['fields']['type']);
    $view->set('display', $display)->save();
    $this->container->get('module_handler')->loadInclude('dc_search', 'install');
    $this->assertStringContainsString('ergänzt', dc_search_update_10002());
    $this->assertArrayHasKey('type', \Drupal\views\Entity\View::load('dc_suche')->getDisplay('default')['display_options']['fields']);
    $this->assertStringContainsString('schon eingerichtet', dc_search_update_10002());
  }

}
