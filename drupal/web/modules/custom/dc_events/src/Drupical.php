<?php

declare(strict_types=1);

namespace Drupal\dc_events;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use GuzzleHttp\ClientInterface;

/**
 * Übernimmt Termine aus dem offenen Drupical-Datenstrom (ADR-0052).
 *
 * Es ist ein reiner Abruf öffentlicher Termindaten vom Server aus. Es werden keine Angaben
 * von Mitgliedern übertragen. Übernommen werden nur Termine in den eingestellten Ländern
 * (Standard: Germany). Importierte Termine gehören dem anonymen Benutzer; Mitglieder
 * können sie nicht verändern. Ein erneuter Abruf aktualisiert Titel, Zeit und Ort.
 */
final class Drupical {

  public const FEED = 'https://api.drupical.com/data/events.json';
  public const KINDS = ['drupalcamp' => 'conference', 'drupalcon' => 'conference', 'external' => 'conference', 'localmeetup' => 'meetup', 'meetup' => 'meetup', 'contribution' => 'sprint', 'sprint' => 'sprint', 'training' => 'training'];
  public const FORMATS = ['in_person' => 'onsite', 'onsite' => 'onsite', 'online' => 'online', 'hybrid' => 'hybrid'];

  public function __construct(
    private readonly ClientInterface $http,
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly ConfigFactoryInterface $configFactory,
    private readonly LoggerChannelInterface $logger,
  ) {}

  /**
   * Prüft und bereinigt einen Termin aus dem Datenstrom.
   *
   * @param array<string,mixed> $e
   *
   * @return array{title:string,link:string,from:int,to:int,city:string,kind:string,format:string}|null
   */
  public static function normalize(array $e): ?array {
    $link = (string) ($e['link'] ?? $e['source'] ?? '');
    $parts = parse_url($link);
    if (!$parts || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['user']) || isset($parts['port'])) {
      return NULL;
    }
    $title = trim(strip_tags((string) ($e['title'] ?? '')));
    $from = (int) ($e['from'] ?? 0);
    if ($title === '' || $from <= 0) {
      return NULL;
    }
    $to = (int) ($e['to'] ?? $from);
    return [
      'title' => mb_substr($title, 0, 255),
      'link' => $link,
      'from' => $from,
      'to' => $to >= $from ? $to : $from,
      'city' => mb_substr(trim(strip_tags((string) ($e['city'] ?? ''))), 0, 255),
      'kind' => self::KINDS[(string) ($e['type'] ?? '')] ?? 'other',
      'format' => self::FORMATS[(string) ($e['format'] ?? '')] ?? 'onsite',
    ];
  }

  /**
   * Ruft den Datenstrom ab und legt Termine an oder aktualisiert sie.
   *
   * @return array{created:int,updated:int,skipped:int}|null
   *   NULL, wenn der Abruf nicht gelang.
   */
  public function import(?int $now = NULL): ?array {
    $config = $this->configFactory->get('dc_events.settings');
    $countries = array_map('strval', (array) $config->get('countries'));
    try {
      $response = $this->http->request('GET', self::FEED, ['timeout' => 15, 'headers' => ['Accept' => 'application/json', 'User-Agent' => 'Drupal-Center-Import'], 'allow_redirects' => ['max' => 2, 'protocols' => ['https']]]);
      $data = json_decode((string) $response->getBody(), TRUE, 8, JSON_THROW_ON_ERROR);
    }
    catch (\Throwable $e) {
      $this->logger->warning('Drupical-Abruf fehlgeschlagen: @m', ['@m' => $e->getMessage()]);
      return NULL;
    }
    return $this->importRecords((array) $data, FALSE, $now);
  }

  /**
   * Legt Termine an oder aktualisiert sie (Länderfilter wie in dc_events.settings).
   *
   * @param iterable<mixed> $records
   *   Einträge im Drupical-Format (title, link, from, to, city, type, country, format).
   * @param bool $includePast
   *   TRUE nimmt auch vergangene Termine mit (einmaliger Archiv-Import).
   *
   * @return array{created:int,updated:int,skipped:int}
   */
  public function importRecords(iterable $records, bool $includePast = FALSE, ?int $now = NULL): array {
    $countries = array_map('strval', (array) $this->configFactory->get('dc_events.settings')->get('countries'));
    $stats = ['created' => 0, 'updated' => 0, 'skipped' => 0];
    $storage = $this->entityTypeManager->getStorage('node');
    $now ??= time();
    foreach ($records as $raw) {
      if (!is_array($raw) || !in_array((string) ($raw['country'] ?? ''), $countries, TRUE) || !($e = self::normalize($raw)) || (!$includePast && $e['to'] < $now - 86400)) {
        $stats['skipped']++;
        continue;
      }
      $when = ['value' => gmdate('Y-m-d\TH:i:s', $e['from']), 'end_value' => gmdate('Y-m-d\TH:i:s', $e['to'])];
      $ids = $storage->getQuery()->accessCheck(FALSE)->condition('type', 'event')->condition('field_event_url.uri', $e['link'])->range(0, 1)->execute();
      $node = $ids ? $storage->load((int) reset($ids)) : NULL;
      if ($node && (int) $node->getOwnerId() !== 0) {
        // Von einem Mitglied angelegt oder übernommen: nicht überschreiben.
        $stats['skipped']++;
        continue;
      }
      $values = [
        'title' => $e['title'], 'field_event_when' => $when, 'field_event_kind' => $e['kind'],
        'field_event_format' => $e['format'], 'field_event_place' => $e['city'],
        'field_event_url' => ['uri' => $e['link'], 'title' => 'Zur Terminseite'],
      ];
      if ($node) {
        foreach ($values as $field => $value) {
          $node->set($field, $value);
        }
        $node->save();
        $stats['updated']++;
      }
      else {
        $storage->create($values + [
          'type' => 'event', 'status' => 1, 'uid' => 0,
          'field_event_body' => ['value' => 'Dieser Termin wurde von Drupical übernommen (Quelle: drupal.org/community/events). Einzelheiten stehen auf der verlinkten Terminseite.', 'format' => 'plain_text'],
        ])->save();
        $stats['created']++;
      }
    }
    return $stats;
  }

}
