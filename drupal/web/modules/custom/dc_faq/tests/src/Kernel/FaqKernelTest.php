<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_faq\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use Drupal\dc_faq\Controller\FaqController;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel-Test: FAQ als bearbeitbarer Inhaltstyp mit Seite /faq.
 *
 */

#[Group('dc_faq')]
#[RunTestsInSeparateProcesses]
final class FaqKernelTest extends KernelTestBase {

  protected static $modules = ['system', 'user', 'field', 'text', 'filter', 'editor', 'ckeditor5', 'node', 'block', 'path_alias', 'dc_faq'];

  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('path_alias');
    $this->installEntitySchema('node');
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['system', 'node', 'filter', 'editor', 'ckeditor5', 'dc_faq']);
    $this->container->get('theme_installer')->install(['dc_theme']);
    $this->config('system.theme')->set('default', 'dc_theme')->save();
    $this->container->get('theme.manager')->setActiveTheme($this->container->get('theme.initialization')->initTheme('dc_theme'));
    \Drupal\user\Entity\Role::load('anonymous')?->grantPermissions(['access content'])->save();
    $this->container->get('router.builder')->rebuild();
    User::create(['name' => 'anon', 'status' => 0])->save();
  }

  private function faq(string $title, string $answer, int $weight, bool $published = TRUE): Node {
    $node = Node::create([
      'type' => 'faq', 'title' => $title, 'status' => (int) $published,
      'field_faq_answer' => ['value' => $answer, 'format' => 'faq_html'],
      'field_faq_weight' => $weight,
    ]);
    $node->save();
    return $node;
  }

  private function page(): string {
    $this->container->get('current_user')->setAccount(User::getAnonymousUser());
    $build = FaqController::create($this->container)->page();
    return (string) $this->container->get('renderer')->renderRoot($build);
  }

  public function testOrderedPublishedEntriesAsDetails(): void {
    $this->faq('Zweite', '<p>B</p>', 20);
    $this->faq('Erste', '<p>A</p>', 10);
    $this->faq('Entwurf', '<p>X</p>', 5, FALSE);
    $html = $this->page();
    $this->assertStringContainsString('<details', $html);
    $this->assertSame(substr_count($html, '<details'), substr_count($html, 'name="faq"'), 'Nur ein Eintrag gleichzeitig offen.');
    $this->assertLessThan(strpos($html, 'Zweite'), strpos($html, 'Erste'), 'Sortierung nach Gewicht.');
    $this->assertStringNotContainsString('Entwurf', $html, 'Unveröffentlichtes bleibt verborgen.');
  }

  public function testEditedEntryShowsNewTextAfterCacheTagInvalidation(): void {
    $node = $this->faq('Frage', '<p>alt</p>', 1);
    $this->assertStringContainsString('alt', $this->page());
    $node->set('field_faq_answer', ['value' => '<p>neu</p>', 'format' => 'faq_html'])->save();
    $this->assertStringContainsString('neu', $this->page());
  }

  public function testScriptsAreFilteredFromAnswers(): void {
    $this->faq('XSS', '<p>ok</p><script>alert(1)</script>', 1);
    $this->assertStringNotContainsString('<script', $this->page());
  }

  public function testEditorRoleCanManageFaqOnly(): void {
    $role = Role::load('faq_editor');
    $this->assertNotNull($role);
    foreach (['create faq content', 'edit any faq content', 'use text format faq_html'] as $perm) {
      $this->assertTrue($role->hasPermission($perm), $perm);
    }
    $this->assertFalse($role->hasPermission('administer nodes'));
    $this->assertFalse($role->hasPermission('administer users'));
  }

  public function testEmptyPageHasHint(): void {
    $this->assertStringContainsString('Noch keine Einträge', $this->page());
  }


  /**
   * Der WYSIWYG-Editor (CKEditor 5) ist für das FAQ-Format gültig konfiguriert.
   */
  public function testFaqFormatUsesValidCkeditor5(): void {
    $editor = \Drupal\editor\Entity\Editor::load('faq_html');
    $this->assertNotNull($editor);
    $this->assertSame('ckeditor5', $editor->getEditor());
    $violations = $editor->getTypedData()->validate();
    $messages = [];
    foreach ($violations as $v) {
      $messages[] = $v->getPropertyPath() . ': ' . $v->getMessage();
    }
    $this->assertSame([], $messages);
    $format = \Drupal\filter\Entity\FilterFormat::load('faq_html');
    $violations = $format->getTypedData()->validate();
    $messages = [];
    foreach ($violations as $v) {
      $messages[] = $v->getPropertyPath() . ': ' . $v->getMessage();
    }
    $this->assertSame([], $messages);
  }

  public function testSeedCreatesBeginnerQuestionsOnce(): void {
    $this->container->get('module_handler')->loadInclude('dc_faq', 'install');
    $this->assertSame(13, dc_faq_seed());
    $this->assertSame(0, dc_faq_seed());
    $html = $this->page();
    $this->assertLessThan(strpos($html, 'Was kostet Drupal?'), strpos($html, 'Was ist Drupal überhaupt?'));
    // Der Filter darf von den Antworten nichts wegnehmen.
    foreach (\Drupal::entityTypeManager()->getStorage('node')->loadByProperties(['type' => 'faq']) as $node) {
      $raw = (string) $node->get('field_faq_answer')->value;
      $filtered = (string) check_markup($raw, 'faq_html');
      foreach (['<li>', '<a ', '<code>', '<strong>'] as $tag) {
        $this->assertSame(substr_count($raw, $tag), substr_count($filtered, $tag), $node->label());
      }
    }
  }

}
