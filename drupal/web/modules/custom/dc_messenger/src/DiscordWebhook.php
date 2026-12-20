<?php

declare(strict_types=1);

namespace Drupal\dc_messenger;

use Drupal\Core\Site\Settings;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Log\LoggerInterface;

/**
 * Schreibt Ankündigungen in einen Discord-Kanal.
 *
 * Die Webhook-Adresse ist das Geheimnis und wird nie protokolliert.
 */
class DiscordWebhook {

  public function __construct(private readonly ClientInterface $http, private readonly LoggerInterface $logger) {}

  public function configured(): bool {
    return str_starts_with((string) Settings::get('dc_discord_webhook', ''), 'https://discord.com/api/webhooks/');
  }

  /**
   * @return bool
   *   FALSE, wenn ein späterer Versuch sinnvoll ist.
   */
  public function announce(string $label, string $title, string $url): bool {
    if (!$this->configured()) {
      return TRUE;
    }
    // Titel kommen von Mitgliedern: keine Erwähnungen und keine versteckten Links.
    $safe = preg_replace('/([\\\\`*_~|<>\[\]()#@:-])/', '\\\\$1', $title);
    try {
      $this->http->request('POST', (string) Settings::get('dc_discord_webhook'), [
        'json' => ['content' => $label . ': ' . $safe . "\n" . $url, 'allowed_mentions' => ['parse' => []]],
        'timeout' => 10,
      ]);
      return TRUE;
    }
    catch (GuzzleException $e) {
      $this->logger->warning('Discord-Ankündigung fehlgeschlagen: @code', ['@code' => $e->getCode()]);
      // Außer bei „zu viele Anfragen“ ändert sich an einem 4xx-Fehler nichts.
      return $e->getCode() >= 400 && $e->getCode() < 500 && $e->getCode() !== 429;
    }
  }

}
