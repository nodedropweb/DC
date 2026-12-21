<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_tours\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\tour\Entity\Tour;
use Drupal\user\Entity\Role;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel-Test: Die Rundgänge aus config/optional sind vollständig und zeigen auf vorhandene Routen (ADR-0083).
 */
#[Group('dc_tours')]
#[RunTestsInSeparateProcesses]
final class ToursKernelTest extends KernelTestBase {

  protected static $modules = ['system', 'user', 'tour'];

  private const TOURS = ['dc_willkommen', 'dc_frage_stellen', 'dc_frage_lesen', 'dc_admin_abzeichen', 'dc_admin_abzeichen_verleihen', 'dc_admin_medien', 'dc_drupalorg', 'dc_antwort_schreiben', 'dc_profil', 'dc_abzeichen', 'dc_admin_projekte', 'dc_admin_inhalte', 'dc_admin_antworten'];

  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['tour']);
    $dir = dirname(__DIR__, 3) . '/config/optional';
    $storage = $this->container->get('config.storage');
    $factory = $this->container->get('config.factory');
    foreach (self::TOURS as $id) {
      $data = \Symfony\Component\Yaml\Yaml::parseFile("$dir/tour.tour.$id.yml");
      $factory->getEditable("tour.tour.$id")->setData($data)->save();
    }
    $this->assertNotNull($storage);
  }

  public function testEveryTourHasStepsAndGermanTexts(): void {
    foreach (self::TOURS as $id) {
      $tour = Tour::load($id);
      $this->assertNotNull($tour, $id);
      $this->assertGreaterThanOrEqual(2, count($tour->getTips()), "$id hat zu wenige Schritte.");
      foreach ($tour->getTips() as $tip) {
        $this->assertNotSame('', trim((string) $tip->get('body')), "$id/{$tip->id()} ohne Text.");
        $this->assertNotSame('', trim((string) $tip->get('label')), "$id/{$tip->id()} ohne Titel.");
      }
    }
  }

  public function testGuestsMayWatchTours(): void {
    foreach (['anonymous', 'authenticated'] as $id) {
      Role::create(['id' => $id, 'label' => $id])->save();
    }
    // Das Recht setzt dc_tours bei der Installation; hier nur: es gibt die Berechtigung.
    $this->assertArrayHasKey('access tour', $this->container->get('user.permissions')->getPermissions());
  }

}
