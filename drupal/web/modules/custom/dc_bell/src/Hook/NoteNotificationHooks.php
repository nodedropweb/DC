<?php

declare(strict_types=1);

namespace Drupal\dc_bell\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\danse\Service as DanseService;
use Drupal\dc_bell\NotePayload;
use Drupal\dc_bell\Plugin\Danse\DcNote;
use Drupal\user\UserDataInterface;

/**
 * Meldungen für Antwort-Verfasser: Lösung angenommen, hilfreich bewertet (ADR-0058).
 *
 * „Hilfreich“ wird gebündelt: Gemeldet wird nur, wenn die Summe der Bewertungen eine Stufe erreicht,
 * nicht bei jeder einzelnen Stimme.
 */
final class NoteNotificationHooks {

  /** Summen, bei denen gemeldet wird. */
  public const LEVELS = [1, 5, 10, 25, 50, 100];

  public function __construct(
    private readonly DanseService $danse,
    private readonly UserDataInterface $userData,
  ) {}

  #[Hook('dc_answer_accepted')]
  public function accepted(int $authorUid, int $commentId, int $actorUid): void {
    if ($authorUid > 0 && $authorUid !== $actorUid) {
      $this->notify($authorUid, NotePayload::ACCEPTED, $commentId, 0);
    }
  }

  #[Hook('dc_answer_voted')]
  public function voted(int $authorUid, int $commentId, int $value, int $total): void {
    if ($authorUid > 0 && $value === 1 && in_array($total, self::LEVELS, TRUE)) {
      $this->notify($authorUid, NotePayload::HELPFUL, $commentId, $total);
    }
  }

  private function notify(int $uid, string $kind, int $commentId, int $level): void {
    $plugin = $this->danse->getPluginInstance('dc_note');
    if ($plugin instanceof DcNote) {
      // Das Konto folgt seiner eigenen Anerkennung immer; die Meldung geht nur an dieses Konto.
      $this->userData->set('danse', $uid, NotePayload::subscriptionKey($uid), 1);
      $plugin->createNoteEvent($uid, $kind, $commentId, $level);
    }
  }

}
