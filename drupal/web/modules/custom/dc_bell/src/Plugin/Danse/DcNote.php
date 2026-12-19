<?php

declare(strict_types=1);

namespace Drupal\dc_bell\Plugin\Danse;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\danse\Attribute\Danse;
use Drupal\danse\Entity\EventInterface;
use Drupal\danse\PayloadInterface;
use Drupal\danse\PluginBase;
use Drupal\dc_bell\NotePayload;

/**
 * Danse-Ereignisse für Anerkennung: Antwort als Lösung angenommen, Antwort hilfreich bewertet.
 */
#[Danse(
  id: 'dc_note',
  label: new TranslatableMarkup('Anerkennung'),
  description: new TranslatableMarkup('Meldet, dass eine eigene Antwort angenommen oder hilfreich bewertet wurde.'),
)]
class DcNote extends PluginBase {

  public const TOPIC = 'recognised';

  public function assertPayload(PayloadInterface $payload): bool {
    return $payload instanceof NotePayload;
  }

  public function createNoteEvent(int $uid, string $kind, int $commentId, int $level): ?EventInterface {
    $payload = new NotePayload($uid, $kind, $commentId, $level);
    return $this->createEvent(self::TOPIC, $payload->label(new \Drupal\danse\Entity\Event([], 'danse_event')), $payload);
  }

}
