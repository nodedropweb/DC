<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_media\Unit;

use Drupal\dc_media\MetadataCleaner;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Metadaten aus Bildern entfernen, ohne die Bilddaten anzufassen (ADR-0080).
 */
#[Group('dc_media')]
final class MetadataCleanerTest extends TestCase {

  private function jpeg(): string {
    $image = imagecreatetruecolor(8, 6);
    ob_start();
    imagejpeg($image);
    return (string) ob_get_clean();
  }

  /** Setzt einen EXIF-Block mit Orientation und einer Ortsangabe hinter das SOI. */
  private function withExif(string $jpeg, int $orientation): string {
    $tiff = "II*\0\x08\0\0\0" . pack('v', 2)
      . pack('vvVv', 0x0112, 3, 1, $orientation) . "\0\0"
      . pack('vvVV', 0x8825, 4, 1, 0)
      . "\0\0\0\0" . 'GPS-GEHEIM-52.5200N';
    $payload = "Exif\0\0" . $tiff;
    $segment = "\xFF\xE1" . pack('n', strlen($payload) + 2) . $payload;
    $text = 'Kamera-Modell';
    $comment = "\xFF\xFE" . pack('n', 2 + strlen($text)) . $text;
    return "\xFF\xD8" . $segment . $comment . substr($jpeg, 2);
  }

  public function testJpegLosesLocationButKeepsRotationAndPixels(): void {
    $original = $this->jpeg();
    $dirty = $this->withExif($original, 6);
    $this->assertStringContainsString('GPS-GEHEIM', $dirty);
    $clean = (new MetadataCleaner())->cleanJpeg($dirty);
    $this->assertNotNull($clean);
    $this->assertStringNotContainsString('GPS-GEHEIM', $clean);
    $this->assertStringNotContainsString('Kamera-Modell', $clean);
    // Die Drehung (6) bleibt in einem kleinen EXIF-Block erhalten.
    $this->assertStringContainsString("Exif\0\0MM\0*", $clean);
    $this->assertStringContainsString("\x01\x12\0\x03\0\0\0\x01\0\x06", $clean);
    // Das Bild bleibt lesbar, und die Bilddaten hinter den Kopfzeilen sind unverändert.
    $this->assertNotFalse(imagecreatefromstring($clean));
    $this->assertStringEndsWith(substr($original, strpos($original, "\xFF\xDA")), $clean);
  }

  public function testJpegWithoutRotationGetsNoExifAtAll(): void {
    $clean = (new MetadataCleaner())->cleanJpeg($this->withExif($this->jpeg(), 1));
    $this->assertNotNull($clean);
    $this->assertStringNotContainsString('Exif', $clean);
    $this->assertNotFalse(imagecreatefromstring($clean));
  }

  public function testPngTextChunksAreRemoved(): void {
    $image = imagecreatetruecolor(4, 4);
    ob_start();
    imagepng($image);
    $png = (string) ob_get_clean();
    $chunk = static fn (string $type, string $data): string => pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
    $dirty = substr($png, 0, 33) . $chunk('tEXt', "Author\0Max Muster") . $chunk('eXIf', 'GPS-GEHEIM') . substr($png, 33);
    $this->assertStringContainsString('Max Muster', $dirty);
    $clean = (new MetadataCleaner())->cleanPng($dirty);
    $this->assertSame($png, $clean, 'Nach dem Entfernen ist das PNG wieder bitgleich mit dem Original.');
  }

  public function testCleansFilesBehindStreamWrappers(): void {
    // Adressen mit "://" gehen über den Stream-Wrapper, wie s3:// im Objektspeicher (ADR-0081): kein Umbenennen, kein chmod.
    $dir = sys_get_temp_dir() . '/dc-cleaner-' . bin2hex(random_bytes(4));
    mkdir($dir);
    $path = $dir . '/foto.jpg';
    file_put_contents($path, $this->withExif($this->jpeg(), 6));
    $size = (new MetadataCleaner())->clean('file://' . $path, 'image/jpeg');
    $this->assertNotNull($size);
    $this->assertSame($size, filesize($path));
    $this->assertStringNotContainsString('GPS-GEHEIM', (string) file_get_contents($path));
    $this->assertNull((new MetadataCleaner())->clean('file://' . $path, 'image/jpeg'), 'Ein zweiter Lauf ändert nichts mehr.');
    $this->assertSame([], glob($dir . '/*.tmp'), 'Keine Reste.');
    unlink($path);
    rmdir($dir);
  }

  public function testOtherDataIsLeftAlone(): void {
    $cleaner = new MetadataCleaner();
    $this->assertNull($cleaner->cleanJpeg('kein JPEG'));
    $this->assertNull($cleaner->cleanPng('kein PNG'));
  }

}
