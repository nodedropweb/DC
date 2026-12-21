<?php

declare(strict_types=1);

namespace Drupal\dc_media;

/**
 * Entfernt Metadaten (Ortsdaten, Kamera, Autorin, Programmangaben) aus hochgeladenen Bildern (ADR-0080).
 *
 * JPEG: EXIF, XMP, Photoshop-Block und Kommentare fliegen raus. Nur die Drehung (Orientation) bleibt als winziger
 * EXIF-Block erhalten, sonst würden Hochformatfotos seitlich liegen. Farbprofil (ICC) bleibt.
 * PNG: Textblöcke, EXIF und Zeitstempel fliegen raus.
 * Die Bilddaten selbst werden nicht neu berechnet, es gibt keinen Qualitätsverlust. Andere Formate bleiben unverändert.
 */
final class MetadataCleaner {

  private const PNG_DROP = ['eXIf', 'tEXt', 'zTXt', 'iTXt', 'tIME'];

  /**
   * Bereinigt die Datei an Ort und Stelle (lokaler Pfad oder Adresse eines Stream-Wrappers wie s3://).
   *
   * Gibt die neue Größe in Byte zurück, wenn sich etwas geändert hat, sonst NULL.
   */
  public function clean(string $path, string $mime): ?int {
    $stream = str_contains($path, '://');
    if (!$stream && (!is_file($path) || !is_writable($path))) {
      return NULL;
    }
    $in = @file_get_contents($path);
    if ($in === FALSE) {
      return NULL;
    }
    $out = match ($mime) {
      'image/jpeg' => $this->cleanJpeg($in),
      'image/png' => $this->cleanPng($in),
      default => NULL,
    };
    if ($out === NULL || $out === $in) {
      return NULL;
    }
    if ($stream) {
      // Objektspeicher: kein Umbenennen und keine Dateirechte, die Datei wird einfach neu geschrieben.
      return file_put_contents($path, $out) === FALSE ? NULL : strlen($out);
    }
    $tmp = $path . '.tmp';
    if (file_put_contents($tmp, $out) === FALSE) {
      @unlink($tmp);
      return NULL;
    }
    @chmod($tmp, fileperms($path) & 0777);
    return rename($tmp, $path) ? strlen($out) : NULL;
  }

  public function cleanJpeg(string $data): ?string {
    if (!str_starts_with($data, "\xFF\xD8")) {
      return NULL;
    }
    $len = strlen($data);
    $pos = 2;
    $kept = '';
    $orientation = 1;
    $inserted = FALSE;
    while ($pos + 4 <= $len && $data[$pos] === "\xFF") {
      $marker = ord($data[$pos + 1]);
      if ($marker === 0xDA) {
        break;
      }
      if ($marker === 0xFF || ($marker >= 0xD0 && $marker <= 0xD9) || $marker === 0x01) {
        $kept .= substr($data, $pos, 2);
        $pos += 2;
        continue;
      }
      $size = (ord($data[$pos + 2]) << 8) | ord($data[$pos + 3]);
      if ($size < 2 || $pos + 2 + $size > $len) {
        return NULL;
      }
      $segment = substr($data, $pos, 2 + $size);
      $payload = substr($segment, 4);
      $drop = $marker === 0xFE || $marker === 0xED
        || ($marker === 0xE1 && (str_starts_with($payload, "Exif\0\0") || str_starts_with($payload, 'http://ns.adobe.com/xap/')));
      if ($marker === 0xE1 && str_starts_with($payload, "Exif\0\0")) {
        $orientation = $this->orientation(substr($payload, 6));
      }
      if (!$drop) {
        $kept .= $segment;
      }
      $pos += 2 + $size;
    }
    $rest = substr($data, $pos);
    $head = '';
    // JFIF-Block (APP0) muss vorn stehen; das kleine EXIF mit der Drehung kommt direkt dahinter.
    if (str_starts_with($kept, "\xFF\xE0")) {
      $size = (ord($kept[2]) << 8) | ord($kept[3]);
      $head = substr($kept, 0, 2 + $size);
      $kept = substr($kept, 2 + $size);
    }
    $orient = ($orientation >= 2 && $orientation <= 8) ? $this->orientationSegment($orientation) : '';
    return "\xFF\xD8" . $head . $orient . $kept . $rest;
  }

  public function cleanPng(string $data): ?string {
    if (!str_starts_with($data, "\x89PNG\r\n\x1a\n")) {
      return NULL;
    }
    $len = strlen($data);
    $pos = 8;
    $out = substr($data, 0, 8);
    while ($pos + 12 <= $len) {
      $size = unpack('N', substr($data, $pos, 4))[1];
      $type = substr($data, $pos + 4, 4);
      $total = 12 + $size;
      if ($pos + $total > $len) {
        return NULL;
      }
      if (!in_array($type, self::PNG_DROP, TRUE)) {
        $out .= substr($data, $pos, $total);
      }
      $pos += $total;
      if ($type === 'IEND') {
        break;
      }
    }
    return $out;
  }

  /**
   * Liest die Drehung (Tag 0x0112) aus einem TIFF-Block.
   */
  private function orientation(string $tiff): int {
    if (strlen($tiff) < 14) {
      return 1;
    }
    $little = str_starts_with($tiff, 'II');
    if (!$little && !str_starts_with($tiff, 'MM')) {
      return 1;
    }
    $short = static fn (string $s): int => unpack($little ? 'v' : 'n', $s)[1];
    $long = static fn (string $s): int => unpack($little ? 'V' : 'N', $s)[1];
    $ifd = $long(substr($tiff, 4, 4));
    if ($ifd + 2 > strlen($tiff)) {
      return 1;
    }
    $count = $short(substr($tiff, $ifd, 2));
    for ($i = 0; $i < $count; $i++) {
      $entry = $ifd + 2 + 12 * $i;
      if ($entry + 12 > strlen($tiff)) {
        break;
      }
      if ($short(substr($tiff, $entry, 2)) === 0x0112) {
        return $short(substr($tiff, $entry + 8, 2));
      }
    }
    return 1;
  }

  /**
   * Baut einen EXIF-Block, der nur die Drehung enthält.
   */
  private function orientationSegment(int $orientation): string {
    $tiff = "MM\0\x2A\0\0\0\x08" . "\0\x01" . "\x01\x12" . "\0\x03" . "\0\0\0\x01" . pack('n', $orientation) . "\0\0" . "\0\0\0\0";
    $payload = "Exif\0\0" . $tiff;
    return "\xFF\xE1" . pack('n', strlen($payload) + 2) . $payload;
  }

}
