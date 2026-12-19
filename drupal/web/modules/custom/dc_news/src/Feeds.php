<?php

declare(strict_types=1);

namespace Drupal\dc_news;

use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\Core\State\StateInterface;
use GuzzleHttp\ClientInterface;
use Psr\Log\LoggerInterface;

/**
 * Holt die öffentlichen Versions- und Sicherheits-Feeds von drupal.org (ADR-0062).
 *
 * Reiner Abruf vom Server aus; es werden keine Angaben von Mitgliedern übertragen.
 * Übernommen werden nur Titel, Datum und Link auf drupal.org (auch classic.drupal.org).
 */
final class Feeds {

  public const RELEASES = 'https://www.drupal.org/node/3060/release/feed';
  public const SECURITY = [
    'Core' => 'https://www.drupal.org/security/rss.xml',
    'Contrib' => 'https://www.drupal.org/security/contrib/rss.xml',
    'PSA' => 'https://www.drupal.org/security/psa/rss.xml',
  ];
  public const STATE_VERSIONS = 'dc_news.versions';
  public const STATE_SECURITY = 'dc_news.security';
  public const TAG = 'dc_news:feeds';
  private const MAX_BYTES = 2000000;

  public function __construct(
    private readonly ClientInterface $http,
    private readonly StateInterface $state,
    private readonly CacheTagsInvalidatorInterface $invalidator,
    private readonly LoggerInterface $logger,
  ) {}

  /**
   * Liest die Einträge eines RSS-Dokuments.
   *
   * @return list<array{title:string,link:string,date:int}>
   */
  public static function parse(string $xml): array {
    // Keine Dokumenttypen: damit sind Entity-Angriffe ausgeschlossen.
    if ($xml === '' || stripos($xml, '<!DOCTYPE') !== FALSE) {
      return [];
    }
    $previous = libxml_use_internal_errors(TRUE);
    $doc = simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    if ($doc === FALSE || !isset($doc->channel->item)) {
      return [];
    }
    $items = [];
    foreach ($doc->channel->item as $item) {
      $title = trim(strip_tags((string) $item->title));
      $link = trim((string) $item->link);
      if ($title === '' || !preg_match('#^https://(?:(?:www|classic)\.)?drupal\.org/#', $link)) {
        continue;
      }
      $items[] = [
        'title' => mb_substr($title, 0, 200),
        'link' => $link,
        'date' => (int) strtotime((string) $item->pubDate),
      ];
    }
    return $items;
  }

  /**
   * Die neueste stabile Version je Versionszweig, höchster Zweig zuerst.
   *
   * @param list<array{title:string,link:string,date:int}> $items
   *
   * @return list<array{version:string,link:string,date:int}>
   */
  public static function latestStable(array $items, int $limit = 3): array {
    $branches = [];
    foreach ($items as $item) {
      if (!preg_match('/^drupal (\d+\.\d+)\.(\d+)$/i', $item['title'], $m)) {
        continue;
      }
      $version = $m[1] . '.' . $m[2];
      if (!isset($branches[$m[1]]) || version_compare($version, $branches[$m[1]]['version'], '>')) {
        $branches[$m[1]] = ['version' => $version, 'link' => $item['link'], 'date' => $item['date']];
      }
    }
    uksort($branches, static fn ($a, $b) => version_compare((string) $b, (string) $a));
    return array_slice(array_values($branches), 0, $limit);
  }

  /**
   * Trennt „Projekt - Einstufung - Art - SA-Nummer“ in Überschrift und Zusatz.
   *
   * @return array{title:string,detail:string}
   *   Andere Titel bleiben ganz die Überschrift.
   */
  public static function splitAdvisory(string $title): array {
    $parts = explode(' - ', $title);
    if (count($parts) < 4 || !str_starts_with((string) end($parts), 'SA-')) {
      return ['title' => $title, 'detail' => ''];
    }
    array_pop($parts);
    $type = array_pop($parts);
    $risk = array_pop($parts);
    return ['title' => implode(' - ', $parts), 'detail' => $risk . ' · ' . $type];
  }

  /**
   * Ruft alle Feeds ab. Bei einem Fehler bleibt der letzte Stand erhalten.
   */
  public function refresh(): void {
    $releases = $this->fetch(self::RELEASES);
    if ($releases !== NULL && ($versions = self::latestStable($releases))) {
      $this->state->set(self::STATE_VERSIONS, $versions);
    }
    // Je Quelle merken, damit ein einzelner Ausfall nichts löscht.
    $security = (array) $this->state->get(self::STATE_SECURITY, []);
    foreach (self::SECURITY as $kind => $url) {
      $items = $this->fetch($url);
      if ($items) {
        $security[$kind] = array_slice($items, 0, 10);
      }
    }
    $this->state->set(self::STATE_SECURITY, $security);
    $this->invalidator->invalidateTags([self::TAG]);
  }

  /**
   * @return list<array{version:string,link:string,date:int}>
   */
  public function versions(): array {
    return (array) $this->state->get(self::STATE_VERSIONS, []);
  }

  /**
   * @return list<array{title:string,link:string,date:int,kind:string}>
   */
  public function security(int $limit = 5): array {
    $all = [];
    foreach ((array) $this->state->get(self::STATE_SECURITY, []) as $kind => $items) {
      foreach ($items as $item) {
        $all[] = $item + ['kind' => (string) $kind];
      }
    }
    usort($all, static fn ($a, $b) => $b['date'] <=> $a['date']);
    return array_slice($all, 0, $limit);
  }

  /**
   * @return list<array{title:string,link:string,date:int}>|null
   */
  private function fetch(string $url): ?array {
    try {
      $response = $this->http->request('GET', $url, [
        'timeout' => 15,
        'allow_redirects' => ['max' => 2, 'protocols' => ['https']],
        'headers' => ['User-Agent' => 'Drupal-Center-Import'],
      ]);
      $body = (string) $response->getBody();
      return strlen($body) > self::MAX_BYTES ? NULL : self::parse($body);
    }
    catch (\Throwable $e) {
      $this->logger->warning('Feed-Abruf fehlgeschlagen (@url): @m', ['@url' => $url, '@m' => $e->getMessage()]);
      return NULL;
    }
  }

}
