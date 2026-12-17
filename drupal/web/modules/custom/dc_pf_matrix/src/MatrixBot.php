<?php

declare(strict_types=1);

namespace Drupal\dc_pf_matrix;

use Drupal\Core\Site\Settings;
use Drupal\user\UserDataInterface;
use Drupal\user\UserInterface;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Log\LoggerInterface;

/**
 * Sendet Nachrichten als Application-Service-Bot @dcbot an Matrix-Nutzer.
 *
 * Der Bot hat kein Passwort; Drupal handelt mit dem as_token (Docker-Secret).
 * Pro Nutzer wird ein privater Direktraum angelegt; gespeichert wird nur die
 * Raum-ID (user.data), sie verschwindet mit dem Konto.
 */
class MatrixBot {

  public const DATA_MODULE = 'dc_pf_matrix';
  public const DATA_ENABLED = 'enabled';
  public const DATA_ROOM = 'room_id';

  public function __construct(
    private readonly ClientInterface $http,
    private readonly UserDataInterface $userData,
    private readonly LoggerInterface $logger,
  ) {}

  /** Opt-in: standardmäßig aus (Privacy by Design). */
  public function isEnabledFor(UserInterface $user): bool {
    return (bool) $this->userData->get(self::DATA_MODULE, (int) $user->id(), self::DATA_ENABLED);
  }

  public function setEnabledFor(int $uid, bool $enabled): void {
    $this->userData->set(self::DATA_MODULE, $uid, self::DATA_ENABLED, $enabled ? 1 : 0);
  }

  public function botId(): string {
    return '@dcbot:' . Settings::get('dc_matrix_server_name', '');
  }

  /** Matrix-ID, wie sie das SSO erzeugt (pseudonym, siehe ADR-0010). */
  public function userId(UserInterface $user): string {
    return '@u' . $user->id() . ':' . Settings::get('dc_matrix_server_name', '');
  }

  /**
   * @return string|null
   *   Raum-ID oder NULL, wenn der Nutzer (noch) kein Matrix-Konto hat.
   */
  public function ensureRoom(UserInterface $user): ?string {
    $room = $this->userData->get(self::DATA_MODULE, (int) $user->id(), self::DATA_ROOM);
    if (is_string($room) && $room !== '') {
      return $room;
    }
    $result = $this->request('POST', '/_matrix/client/v3/createRoom', [
      'preset' => 'trusted_private_chat',
      'is_direct' => TRUE,
      'name' => 'Drupal Center',
      'invite' => [$this->userId($user)],
    ]);
    $room = $result['room_id'] ?? NULL;
    if (is_string($room)) {
      $this->userData->set(self::DATA_MODULE, (int) $user->id(), self::DATA_ROOM, $room);
      return $room;
    }
    return NULL;
  }

  /** Sendet Text in den Raum; $txnId macht den Versand idempotent. */
  public function sendText(string $roomId, string $text, string $txnId): bool {
    $path = '/_matrix/client/v3/rooms/' . rawurlencode($roomId) . '/send/m.room.message/' . rawurlencode($txnId);
    return $this->request('PUT', $path, ['msgtype' => 'm.text', 'body' => $text]) !== NULL;
  }

  private function request(string $method, string $path, array $body): ?array {
    $base = rtrim((string) Settings::get('dc_matrix_api_url', ''), '/');
    $token = (string) Settings::get('dc_matrix_as_token', '');
    if ($base === '' || $token === '') {
      $this->logger->error('Matrix-Kanal nicht konfiguriert (dc_matrix_api_url oder as_token fehlt).');
      return NULL;
    }
    try {
      $response = $this->http->request($method, $base . $path, [
        'headers' => ['Authorization' => 'Bearer ' . $token],
        'query' => ['user_id' => $this->botId()],
        'json' => $body,
        'timeout' => 10,
      ]);
      return json_decode((string) $response->getBody(), TRUE) ?? [];
    }
    catch (GuzzleException $e) {
      // Keine Nutzerdaten/Nachrichteninhalte ins Log.
      $this->logger->warning('Matrix-Anfrage @path fehlgeschlagen: @code', ['@path' => preg_replace('#/rooms/[^/]+#', '/rooms/*', $path), '@code' => $e->getCode()]);
      return NULL;
    }
  }

}
