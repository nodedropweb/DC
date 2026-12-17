<?php

declare(strict_types=1);

namespace Drupal\dc_community\Hook;

use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Render\BubbleableMetadata;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Url;
use Drupal\dc_community\AcceptedAnswer;
use Drupal\dc_community\VoteManager;
use Drupal\votingapi\VoteInterface;

/**
 * Basisfeld für die akzeptierte Antwort und IP-Hash-Verzicht bei Votes.
 */
final class CommunityHooks {

  public function __construct(
    private readonly VoteManager $votes,
    private readonly AcceptedAnswer $accepted,
  ) {}

  /**
   * Stellt dem Comment-Template die Daten für die Vote-Komponente bereit.
   *
   * Es werden nur Summen und der eigene Votum-Status geliefert, nie
   * Einzelvotes anderer Nutzer.
   */
  #[Hook('preprocess_comment')]
  public function preprocessComment(array &$variables): void {
    $comment = $variables['comment'];
    $question = $comment->getCommentedEntity();
    if (!$question || $comment->getCommentedEntityTypeId() !== 'node') {
      return;
    }
    $account = \Drupal::currentUser();
    $own = (int) $comment->getOwnerId() === (int) $account->id();
    $mine = $account->isAuthenticated() ? $this->votes->current($comment, (int) $account->id()) : 0;
    $isAccepted = $this->accepted->get($question) === (int) $comment->id();
    $canVote = $account->hasPermission('vote on answers') && $account->isAuthenticated() && !$own;
    $isAsker = $account->isAuthenticated() && (int) $question->getOwnerId() === (int) $account->id();
    $canAccept = $account->hasPermission('accept answers') && $isAsker && !$own;
    $meta = new BubbleableMetadata();
    $url = static function (bool $allowed, string $route, array $params = []) use ($comment, $meta): string {
      if (!$allowed) {
        return '';
      }
      $generated = Url::fromRoute($route, ['comment' => $comment->id()] + $params)->toString(TRUE);
      $meta->addCacheableDependency($generated);
      $meta->merge(BubbleableMetadata::createFromObject($generated));
      return $generated->getGeneratedUrl();
    };
    $props = [
      'total' => $this->votes->total($comment),
      'my_vote' => $mine,
      'accepted' => $isAccepted,
      'can_vote' => $canVote,
      'can_accept' => $canAccept,
      'up_url' => $url($canVote, 'dc_community.vote', ['value' => $mine === 1 ? 'clear' : 'up']),
      'down_url' => $url($canVote, 'dc_community.vote', ['value' => $mine === -1 ? 'clear' : 'down']),
      'accept_url' => $url($canAccept, $isAccepted ? 'dc_community.unaccept' : 'dc_community.accept'),
    ];
    $build = [
      '#type' => 'component',
      '#component' => 'dc_theme:vote-buttons',
      '#props' => $props,
      '#cache' => [
        'contexts' => ['user'],
        'tags' => [self::cacheTag((int) $comment->id()), 'node:' . $question->id()],
      ],
    ];
    $meta->applyTo($build);
    $variables['dc_votes'] = $build;
    if ($isAccepted) {
      $variables['attributes']['class'][] = 'comment--accepted';
    }
  }

  public static function cacheTag(int $cid): string {
    return 'dc_community:votes:' . $cid;
  }

  /**
   * Votes ändern den Zustand der Antwort-Anzeige.
   */
  #[Hook('entity_insert')]
  public function voteInserted($entity): void {
    $this->invalidate($entity);
  }

  #[Hook('entity_delete')]
  public function voteDeleted($entity): void {
    $this->invalidate($entity);
  }

  private function invalidate($entity): void {
    if ($entity instanceof VoteInterface && $entity->getVotedEntityType() === 'comment') {
      Cache::invalidateTags([self::cacheTag((int) $entity->getVotedEntityId())]);
    }
  }

  #[Hook('entity_base_field_info')]
  public function baseFields(EntityTypeInterface $entity_type): array {
    if ($entity_type->id() !== 'node') {
      return [];
    }
    return [
      AcceptedAnswer::FIELD => BaseFieldDefinition::create('entity_reference')
        ->setLabel(t('Akzeptierte Antwort'))
        ->setSetting('target_type', 'comment')
        ->setCardinality(1),
    ];
  }

  /**
   * Privacy: kein IP-Hash bei Votes dieser Community (Defense in Depth).
   */
  #[Hook('entity_presave')]
  public function votePresave($entity): void {
    if ($entity instanceof VoteInterface && $entity->bundle() === VoteManager::VOTE_TYPE) {
      $entity->set('vote_source', VoteManager::SOURCE);
    }
  }

}
