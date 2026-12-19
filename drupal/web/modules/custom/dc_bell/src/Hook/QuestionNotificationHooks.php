<?php

declare(strict_types=1);

namespace Drupal\dc_bell\Hook;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\danse\Service as DanseService;
use Drupal\dc_bell\Plugin\Danse\DcQuestion;
use Drupal\dc_bell\QuestionFollow;
use Drupal\node\NodeInterface;

/**
 * Meldet eine Frage genau dann, wenn sie veröffentlicht wird (neu angelegt oder nach Freigabe), ADR-0058.
 */
final class QuestionNotificationHooks {

  public function __construct(
    private readonly DanseService $danse,
    private readonly QuestionFollow $follow,
  ) {}

  #[Hook('node_insert')]
  public function inserted(EntityInterface $entity): void {
    if ($entity instanceof NodeInterface && $entity->bundle() === 'question' && $entity->isPublished()) {
      $this->announce($entity);
    }
  }

  #[Hook('node_update')]
  public function updated(EntityInterface $entity): void {
    if (!$entity instanceof NodeInterface || $entity->bundle() !== 'question' || !$entity->isPublished()) {
      return;
    }
    $original = method_exists($entity, 'getOriginal') ? $entity->getOriginal() : ($entity->original ?? NULL);
    if ($original instanceof NodeInterface && !$original->isPublished()) {
      $this->announce($entity);
    }
  }

  private function announce(NodeInterface $node): void {
    $plugin = $this->danse->getPluginInstance('dc_question');
    if ($plugin instanceof DcQuestion) {
      $plugin->createQuestionEvent((int) $node->id(), $this->follow->categoryChain($node), (string) $node->label());
    }
  }

}
