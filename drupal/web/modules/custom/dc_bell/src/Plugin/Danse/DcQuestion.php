<?php

declare(strict_types=1);

namespace Drupal\dc_bell\Plugin\Danse;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\danse\Attribute\Danse;
use Drupal\danse\Entity\EventInterface;
use Drupal\danse\PayloadInterface;
use Drupal\danse\PluginBase;
use Drupal\dc_bell\QuestionPayload;

/**
 * Danse-Ereignisse für neue Fragen (für Folgende einer Kategorie und für „alle neuen Fragen“).
 */
#[Danse(
  id: 'dc_question',
  label: new TranslatableMarkup('Neue Frage'),
  description: new TranslatableMarkup('Meldet eine neue, veröffentlichte Frage an Mitglieder, die der Kategorie folgen.'),
)]
class DcQuestion extends PluginBase {

  public const TOPIC = 'published';

  public function assertPayload(PayloadInterface $payload): bool {
    return $payload instanceof QuestionPayload;
  }

  /**
   * @param int[] $categoryIds
   */
  public function createQuestionEvent(int $nid, array $categoryIds, string $title): ?EventInterface {
    return $this->createEvent(self::TOPIC, $title, new QuestionPayload($nid, $categoryIds, $title));
  }

}
