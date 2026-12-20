<?php

declare(strict_types=1);

namespace Drupal\dc_messenger;

use Drupal\Component\Utility\Crypt;
use Drupal\Core\KeyValueStore\KeyValueExpirableFactoryInterface;
use Drupal\Core\Site\Settings;
use Drupal\Core\State\StateInterface;
use Drupal\user\UserDataInterface;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Log\LoggerInterface;

/**
 * Telegram-Bot: verbindet Konten auf Wunsch und sendet kurze Hinweise.
 *
 * Gespeichert wird nur die Chat-ID (user.data), sie verschwindet mit dem Konto.
 * Der Bot fragt neue Nachrichten selbst ab, es gibt keinen Webhook von außen.
 * Der Token steht in der Adresse der Telegram-Schnittstelle, deshalb werden
 * nie Adressen oder Fehlertexte protokolliert.
 */
class TelegramBot {

  public const DATA_MODULE = 'dc_messenger';
  public const DATA_CHAT = 'telegram_chat';
  private const TTL = 3600;

  public function __construct(
    private readonly ClientInterface $http,
    private readonly UserDataInterface $userData,
    private readonly KeyValueExpirableFactoryInterface $expirable,
    private readonly StateInterface $state,
    private readonly LoggerInterface $logger,
  ) {}

  public function configured(): bool {
    return (string) Settings::get('dc_telegram_bot_token', '') !== '';
  }

  public function chatId(int $uid): string {
    return (string) ($this->userData->get(self::DATA_MODULE, $uid, self::DATA_CHAT) ?? '');
  }

  public function unlink(int $uid): void {
    $this->userData->delete(self::DATA_MODULE, $uid, self::DATA_CHAT);
  }

  /**
   * Adresse, mit der das Mitglied den Bot startet; der Code gilt eine Stunde.
   */
  public function linkUrl(int $uid): ?string {
    $name = $this->username();
    if ($name === NULL) {
      return NULL;
    }
    $store = $this->expirable->get('dc_messenger');
    $code = $store->get("uid:$uid") ?: Crypt::randomBytesBase64(24);
    $store->setWithExpire("uid:$uid", $code, self::TTL);
    $store->setWithExpire("code:$code", $uid, self::TTL);
    return 'https://t.me/' . $name . '?start=' . $code;
  }

  /**
   * Holt neue Nachrichten ab: „/start <Code>“ verbindet, „/stop“ trennt.
   */
  public function processUpdates(): void {
    $offset = (int) $this->state->get('dc_messenger.telegram_offset', 0);
    $result = $this->call('getUpdates', ['offset' => $offset, 'allowed_updates' => ['message']]);
    if ($result['status'] !== 'ok') {
      return;
    }
    $store = $this->expirable->get('dc_messenger');
    foreach ((array) $result['result'] as $update) {
      $offset = max($offset, (int) ($update['update_id'] ?? 0) + 1);
      $chat = $update['message']['chat'] ?? [];
      $text = trim((string) ($update['message']['text'] ?? ''));
      // Nur Einzelchats: In Gruppen dürften andere mitlesen.
      if (($chat['type'] ?? '') !== 'private' || !isset($chat['id'])) {
        continue;
      }
      $id = (string) $chat['id'];
      if ($text === '/stop') {
        foreach ((array) $this->userData->get(self::DATA_MODULE, NULL, self::DATA_CHAT) as $uid => $linked) {
          if ((string) $linked === $id) {
            $this->unlink((int) $uid);
          }
        }
      }
      elseif (preg_match('#^/start ([A-Za-z0-9_-]{10,64})$#', $text, $match) && ($uid = (int) $store->get('code:' . $match[1]))) {
        $this->userData->set(self::DATA_MODULE, $uid, self::DATA_CHAT, $id);
        $store->delete('code:' . $match[1]);
        $store->delete("uid:$uid");
        $this->send($id, 'Verbunden. Du bekommst jetzt Hinweise aus dem Drupal Center. Mit /stop beendest du das.');
      }
    }
    $this->state->set('dc_messenger.telegram_offset', $offset);
  }

  /**
   * @return string
   *   „ok“, „retry“ oder „gone“ (der Bot wurde blockiert, Verbindung hinfällig).
   */
  public function send(string $chatId, string $text): string {
    return $this->call('sendMessage', [
      'chat_id' => $chatId,
      'text' => $text,
      'link_preview_options' => ['is_disabled' => TRUE],
    ])['status'];
  }

  private function username(): ?string {
    if (!$this->configured()) {
      return NULL;
    }
    $name = (string) $this->state->get('dc_messenger.telegram_bot', '');
    if ($name === '') {
      $name = (string) ($this->call('getMe', [])['result']['username'] ?? '');
      if ($name !== '') {
        $this->state->set('dc_messenger.telegram_bot', $name);
      }
    }
    return preg_match('/^[A-Za-z0-9_]+$/', $name) ? $name : NULL;
  }

  /**
   * @param array<string,mixed> $body
   *
   * @return array{status:string,result:mixed}
   */
  private function call(string $method, array $body): array {
    $token = (string) Settings::get('dc_telegram_bot_token', '');
    if ($token === '') {
      return ['status' => 'retry', 'result' => NULL];
    }
    try {
      $response = $this->http->request('POST', 'https://api.telegram.org/bot' . $token . '/' . $method, ['json' => $body ?: new \stdClass(), 'timeout' => 10]);
      $data = json_decode((string) $response->getBody(), TRUE);
      return ['status' => 'ok', 'result' => $data['result'] ?? NULL];
    }
    catch (GuzzleException $e) {
      $this->logger->warning('Telegram-Anfrage @method fehlgeschlagen: @code', ['@method' => $method, '@code' => $e->getCode()]);
      return ['status' => $e->getCode() === 403 ? 'gone' : 'retry', 'result' => NULL];
    }
  }

}
