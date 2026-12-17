<?php

declare(strict_types=1);

namespace Drupal\dc_faq\Controller;

use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Listet veröffentlichte FAQ-Einträge, sortiert nach Gewicht und Titel.
 */
final class FaqController extends ControllerBase {

  public static function create(ContainerInterface $container): static {
    return new static();
  }

  public function page(): array {
    $storage = $this->entityTypeManager()->getStorage('node');
    $ids = $storage->getQuery()->accessCheck(TRUE)
      ->condition('type', 'faq')->condition('status', 1)
      ->sort('field_faq_weight')->sort('title')
      ->execute();
    $build = ['#cache' => ['tags' => ['node_list:faq']]];
    foreach ($storage->loadMultiple($ids) as $node) {
      $build['items'][$node->id()] = [
        '#type' => 'component',
        '#component' => 'dc_theme:faq-item',
        '#slots' => [
          'question' => $node->label(),
          'answer' => $node->get('field_faq_answer')->view(['label' => 'hidden']),
        ],
        '#cache' => ['tags' => $node->getCacheTags()],
      ];
    }
    if (empty($build['items'])) {
      $build['empty'] = ['#markup' => $this->t('Noch keine Einträge.')];
    }
    return $build;
  }

}
