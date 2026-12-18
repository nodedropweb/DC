<?php

declare(strict_types=1);

namespace Drupal\dc_search\Plugin\search_api\processor;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\search_api\Attribute\SearchApiProcessor;
use Drupal\search_api\Datasource\DatasourceInterface;
use Drupal\search_api\Item\ItemInterface;
use Drupal\search_api\Processor\ProcessorPluginBase;
use Drupal\search_api\Processor\ProcessorProperty;

/**
 * Fügt die Texte der VERÖFFENTLICHTEN Antworten zu einer Frage hinzu.
 *
 * Die umgekehrte Referenz von Search API filtert nicht nach dem Status des
 * Kommentars. Ohne diese Prüfung wären zurückgehaltene Antworten (Moderation)
 * über die Suche auffindbar.
 */
#[SearchApiProcessor(
  id: 'dc_published_answers',
  label: new TranslatableMarkup('Veröffentlichte Antworten'),
  description: new TranslatableMarkup('Texte der veröffentlichten Antworten (Kommentare) zu einer Frage.'),
  stages: [
    'add_properties' => 0,
  ],
  locked: TRUE,
  hidden: TRUE,
)]
class PublishedAnswers extends ProcessorPluginBase {

  /**
   * {@inheritdoc}
   */
  public function getPropertyDefinitions(?DatasourceInterface $datasource = NULL): array {
    $properties = [];
    if ($datasource && $datasource->getEntityTypeId() === 'node') {
      $properties['dc_published_answers'] = new ProcessorProperty([
        'label' => new TranslatableMarkup('Veröffentlichte Antworten'),
        'description' => new TranslatableMarkup('Texte der veröffentlichten Antworten zu dieser Frage.'),
        'type' => 'string',
        'processor_id' => $this->getPluginId(),
        'is_list' => TRUE,
      ]);
    }
    return $properties;
  }

  /**
   * {@inheritdoc}
   */
  public function addFieldValues(ItemInterface $item): void {
    $node = $item->getOriginalObject(FALSE)?->getValue();
    if (!$node instanceof EntityInterface || $node->getEntityTypeId() !== 'node' || !$node->id()) {
      return;
    }
    $fields = $this->getFieldsHelper()->filterForPropertyPath($item->getFields(), $item->getDatasourceId(), 'dc_published_answers');
    if (!$fields) {
      return;
    }
    $storage = \Drupal::entityTypeManager()->getStorage('comment');
    $ids = $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('entity_type', 'node')
      ->condition('entity_id', $node->id())
      ->condition('status', 1)
      ->execute();
    if (!$ids) {
      return;
    }
    foreach ($storage->loadMultiple($ids) as $comment) {
      $text = $comment->hasField('comment_body') ? (string) $comment->get('comment_body')->value : '';
      if ($text !== '') {
        foreach ($fields as $field) {
          $field->addValue($text);
        }
      }
    }
  }

}
