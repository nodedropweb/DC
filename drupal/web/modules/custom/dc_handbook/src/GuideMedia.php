<?php

declare(strict_types=1);

namespace Drupal\dc_handbook;

/**
 * Erkennt erlaubte Medienlinks: YouTube-Videos und Bilddateien per https.
 *
 * Es wird nichts hochgeladen und beim Seitenaufruf nichts nachgeladen. Der Besucher
 * lädt ein Video oder Bild erst nach einem Klick (ADR-0052).
 */
final class GuideMedia {

  private const YOUTUBE_HOSTS = ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com'];

  /**
   * @return array{type:string,host:string,source:string,embed:string}|null
   */
  public static function parse(string $url): ?array {
    $url = trim($url);
    if ($url === '' || strlen($url) > 2048) {
      return NULL;
    }
    $p = parse_url($url);
    if (!$p || ($p['scheme'] ?? '') !== 'https' || isset($p['user']) || isset($p['pass']) || empty($p['host'])) {
      return NULL;
    }
    if (isset($p['port']) && (int) $p['port'] !== 443) {
      return NULL;
    }
    $host = strtolower((string) $p['host']);
    if (!preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/', $host)) {
      return NULL;
    }
    $path = (string) ($p['path'] ?? '/');
    parse_str((string) ($p['query'] ?? ''), $q);
    $id = NULL;
    if ($host === 'youtu.be') {
      $id = preg_match('#^/([A-Za-z0-9_-]{11})$#', $path, $m) ? $m[1] : NULL;
    }
    elseif (in_array($host, self::YOUTUBE_HOSTS, TRUE)) {
      if ($path === '/watch' && isset($q['v']) && is_string($q['v']) && preg_match('/^[A-Za-z0-9_-]{11}$/', $q['v'])) {
        $id = $q['v'];
      }
      elseif (preg_match('#^/(?:embed|shorts|live)/([A-Za-z0-9_-]{11})$#', $path, $m)) {
        $id = $m[1];
      }
    }
    if ($id !== NULL) {
      $t = $q['t'] ?? $q['start'] ?? '';
      $start = is_string($t) && preg_match('/^(\d{1,5})s?$/', $t, $m) ? (int) $m[1] : 0;
      return [
        'type' => 'video', 'host' => 'YouTube', 'source' => 'https://www.youtube.com/watch?v=' . $id,
        'embed' => 'https://www.youtube-nocookie.com/embed/' . $id . '?rel=0' . ($start ? '&start=' . $start : ''),
      ];
    }
    if ($host === 'youtu.be' || in_array($host, self::YOUTUBE_HOSTS, TRUE)) {
      return NULL;
    }
    if (preg_match('/\.(png|jpe?g|webp|gif)$/i', $path)) {
      $clean = 'https://' . $host . $path . (isset($p['query']) ? '?' . $p['query'] : '');
      return ['type' => 'image', 'host' => $host, 'source' => $clean, 'embed' => $clean];
    }
    return NULL;
  }

}
