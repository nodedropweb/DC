<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_community\Kernel;

use Drupal\file\Entity\File;
use Drupal\KernelTests\KernelTestBase;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel-Test: Ein neues Profilbild verliert seine Aufnahmedaten.
 */
#[Group('dc_community')]
#[RunTestsInSeparateProcesses]
final class ProfilePictureKernelTest extends KernelTestBase {

  protected static $modules = ['system', 'user', 'field', 'text', 'link', 'options', 'file', 'image', 'user_menu_avatar', 'dc_profile'];

  public function testMetadataRemoved(): void {
    $this->installEntitySchema('user');
    $this->installEntitySchema('file');
    $this->installSchema('file', ['file_usage']);
    $this->installSchema('user', ['users_data']);
    $this->installConfig(['system', 'image', 'dc_profile']);

    $gd = imagecreatetruecolor(40, 20);
    ob_start();
    imagejpeg($gd);
    $jpeg = (string) ob_get_clean();
    // Kommentarsegment als Stellvertreter für Metadaten.
    $secret = 'GEHEIMER-ORT';
    file_put_contents('public://bild.jpg', substr($jpeg, 0, 2) . "\xFF\xFE" . pack('n', strlen($secret) + 2) . $secret . substr($jpeg, 2));
    $file = File::create(['uri' => 'public://bild.jpg', 'filemime' => 'image/jpeg']);
    $file->save();

    User::create(['name' => 'bild', 'user_picture' => ['target_id' => $file->id()]])->save();

    $this->assertStringNotContainsString($secret, (string) file_get_contents('public://bild.jpg'));
    $this->assertNotFalse(getimagesize('public://bild.jpg'));
  }

}
