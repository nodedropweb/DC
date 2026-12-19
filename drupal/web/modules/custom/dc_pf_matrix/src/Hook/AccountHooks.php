<?php

declare(strict_types=1);

namespace Drupal\dc_pf_matrix\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Queue\QueueFactory;
use Drupal\user\UserDataInterface;
use Drupal\user\UserInterface;

/**
 * Merkt gelöschte Konten für die Löschung in Matrix vor (ADR-0067).
 *
 * Die Webanwendung hat bewusst keine Admin-Rechte in Matrix. Abgearbeitet wird
 * die Warteschlange auf dem Server durch scripts/matrix-austritt.sh.
 */
final class AccountHooks {

  public const QUEUE = 'dc_matrix_leave';

  public function __construct(
    private readonly QueueFactory $queues,
    private readonly UserDataInterface $userData,
  ) {}

  #[Hook('user_predelete')]
  public function userPredelete(UserInterface $account): void {
    $uid = (int) $account->id();
    // Auch ohne Raum vormerken: Ein Chat-Konto kann trotzdem bestehen.
    $this->queues->get(self::QUEUE)->createItem([
      'uid' => $uid,
      'room' => (string) ($this->userData->get('dc_pf_matrix', $uid, 'room_id') ?? ''),
    ]);
  }

}
