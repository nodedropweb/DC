<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_profile\Kernel;

use Drupal\field\Entity\FieldConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\user\Entity\Role;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel-Test: Profilfelder, Anzeige und Selbst-Austritt (ADR-0016, ADR-0067, ADR-0076).
 */
#[Group('dc_profile')]
#[RunTestsInSeparateProcesses]
final class ProfileFieldsKernelTest extends KernelTestBase {

  protected static $modules = ['system', 'user', 'field', 'text', 'link', 'options', 'file', 'image', 'user_menu_avatar', 'dc_profile'];

  /** Die Einstellungen von user_menu_avatar haben kein vollständiges Schema (fremdes Modul). */
  protected $strictConfigSchema = FALSE;

  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('file');
    $this->installSchema('file', ['file_usage']);
    $this->installConfig(['system', 'user', 'dc_profile']);
    // Kernel-Tests führen hook_install nicht aus.
    $this->container->get('module_handler')->loadInclude('dc_profile', 'install');
    dc_profile_install();
  }

  public function testProfileFieldsExist(): void {
    foreach (['field_dc_about', 'field_dc_website', 'field_dc_role', 'field_dc_company', 'field_dc_social'] as $name) {
      $this->assertNotNull(FieldConfig::loadByName('user', 'user', $name), $name);
    }
  }

  public function testFieldsAppearInFormAndProfile(): void {
    $repository = $this->container->get('entity_display.repository');
    $form = $repository->getFormDisplay('user', 'user')->getComponents();
    $view = $repository->getViewDisplay('user', 'user')->getComponents();
    foreach (['field_dc_about', 'field_dc_role', 'field_dc_company', 'field_dc_social', 'field_dc_website'] as $name) {
      $this->assertArrayHasKey($name, $form, "$name im Formular");
      $this->assertArrayHasKey($name, $view, "$name im Profil");
    }
  }

  public function testMembersCanLeaveThemselves(): void {
    $this->assertSame('user_cancel_reassign', $this->config('user.settings')->get('cancel_method'), 'Beiträge bleiben anonym.');
    $this->assertTrue(Role::load('authenticated')->hasPermission('cancel account'));
  }

}
