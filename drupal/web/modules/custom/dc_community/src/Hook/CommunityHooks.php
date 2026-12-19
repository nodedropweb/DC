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
use Drupal\dc_community\Badge\BadgeEngine;
use Drupal\dc_community\Reputation;
use Drupal\Core\Entity\Display\EntityViewDisplayInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\dc_community\VoteManager;
use Drupal\votingapi\VoteInterface;

/**
 * Basisfeld für die akzeptierte Antwort und IP-Hash-Verzicht bei Votes.
 */
final class CommunityHooks {

  public function __construct(
    private readonly VoteManager $votes,
    private readonly AcceptedAnswer $accepted,
    private readonly Reputation $reputation,
    private readonly BadgeEngine $badges,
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
    $moderator = $account->isAuthenticated() && $account->hasPermission(AcceptedAnswer::PERM_MODERATE);
    $canAccept = $account->isAuthenticated() && !$own && ($moderator || ($account->hasPermission('accept answers') && $isAsker));
    $helpful = $this->accepted->isHelpful($comment);
    $canMarkHelpful = $account->isAuthenticated() && !$own && ($account->hasPermission(AcceptedAnswer::PERM_HELPFUL) || ($account->hasPermission('accept answers') && $isAsker));
    $meta = new BubbleableMetadata();
    $url = static function (bool $allowed, string $route, array $params = []) use ($comment, &$meta): string {
      if (!$allowed) {
        return '';
      }
      $generated = Url::fromRoute($route, ['comment' => $comment->id()] + $params)->toString(TRUE);
      $meta->addCacheableDependency($generated);
      $meta = $meta->merge(BubbleableMetadata::createFromObject($generated));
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
      'helpful' => $helpful,
      'can_mark_helpful' => $canMarkHelpful,
      'helpful_url' => $url($canMarkHelpful, 'dc_community.helpful', ['value' => $helpful ? 'off' : 'on']),
    ];
    // Wichtig: applyTo() ersetzt #cache komplett, daher gehören Kontext und
    // Tags VORHER in $meta (sonst bekäme jeder die Buttons des ersten Betrachters).
    $meta->addCacheContexts(['user']);
    $meta->addCacheTags([self::cacheTag((int) $comment->id()), 'comment:' . $comment->id(), 'node:' . $question->id()]);
    $build = [
      '#type' => 'component',
      '#component' => 'dc_theme:vote-buttons',
      '#props' => $props,
    ];
    $meta->applyTo($build);
    $variables['dc_votes'] = $build;
    $variables['dc_accepted'] = $isAccepted;
    $variables['dc_helpful'] = $helpful;
    if ($isAccepted) {
      $variables['attributes']['class'][] = 'comment--accepted';
    }
    if ($helpful) {
      $variables['attributes']['class'][] = 'comment--helpful';
    }
  }

  /**
   * Reputation und Badges im Profil (Anzeige der Summe, keine Einzelvotes).
   */
  /**
   * Sortiert die Antworten: akzeptierte zuerst, dann nach Bewertung, dann alt vor neu.
   *
   * Die Reihenfolge hängt an den Votes; deren Cache-Tags werden deshalb am
   * Knoten deklariert, damit eine neue Stimme die Sortierung auffrischt.
   */
  #[Hook('node_view_alter')]
  public function sortAnswers(array &$build, EntityInterface $node, EntityViewDisplayInterface $display): void {
    if (!isset($build['comments'][0]['comments']) || !$node->hasField(AcceptedAnswer::FIELD)) {
      return;
    }
    $list = &$build['comments'][0]['comments'];
    $acceptedId = $this->accepted->get($node);
    $rows = [];
    foreach ($list as $key => $item) {
      if (!is_array($item) || !isset($item['#comment'])) {
        continue;
      }
      $comment = $item['#comment'];
      $cid = (int) $comment->id();
      $rows[$key] = [
        'accepted' => $cid === $acceptedId ? 0 : 1,
        'helpful' => $this->accepted->isHelpful($comment) ? 0 : 1,
        'total' => -$this->votes->total($comment),
        'cid' => $cid,
      ];
      $build['#cache']['tags'][] = self::cacheTag($cid);
    }
    uasort($rows, static fn (array $a, array $b): int => [$a['accepted'], $a['helpful'], $a['total'], $a['cid']] <=> [$b['accepted'], $b['helpful'], $b['total'], $b['cid']]);
    $weight = 0;
    foreach (array_keys($rows) as $key) {
      $list[$key]['#weight'] = $weight++;
    }
    unset($list['#sorted']);
  }

  #[Hook('user_view')]
  public function userView(array &$build, EntityInterface $user, EntityViewDisplayInterface $display, string $view_mode): void {
    if ($view_mode !== 'full' || $user->isAnonymous()) {
      return;
    }
    $stats = $this->reputation->stats((int) $user->id());
    $score = $this->reputation->forUser((int) $user->id());
    $build['dc_reputation'] = [
      '#type' => 'component',
      '#component' => 'dc_theme:reputation-card',
      '#props' => [
        'reputation' => $score,
        'answers' => $stats['answers'],
        'accepted' => $stats['accepted'],
        'badges' => array_map(static fn (array $b): array => array_intersect_key($b, array_flip(['id', 'label', 'description', 'type', 'type_name', 'image', 'url'])), $this->badges->forUser((int) $user->id())),
        'overview_url' => Url::fromRoute('dc_community.badges')->toString(),
      ],
      '#weight' => -10,
      '#cache' => [
        'tags' => [self::ALL_VOTES_TAG, 'comment_list', 'node_list', 'user:' . $user->id(), BadgeEngine::userTag((int) $user->id()), 'config:dc_community.badges'],
        'max-age' => 86400,
      ],
    ];
  }

  public const ALL_VOTES_TAG = 'dc_community:votes_all';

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
      Cache::invalidateTags([self::cacheTag((int) $entity->getVotedEntityId()), self::ALL_VOTES_TAG]);
    }
  }

  #[Hook('entity_base_field_info')]
  public function baseFields(EntityTypeInterface $entity_type): array {
    if ($entity_type->id() === 'comment') {
      return [AcceptedAnswer::HELPFUL_FIELD => AcceptedAnswer::helpfulFieldDefinition()];
    }
    if ($entity_type->id() !== 'node') {
      return [];
    }
    return [
      AcceptedAnswer::FIELD => BaseFieldDefinition::create('entity_reference')
        ->setLabel(t('Akzeptierte Antwort'))
        ->setSetting('target_type', 'comment')
        ->setCardinality(1),
      AcceptedAnswer::SOLVED_FIELD => AcceptedAnswer::solvedFieldDefinition(),
    ];
  }

  /**
   * Status „gelöst“ über der Frage, mit Knopf für Fragesteller und Moderation.
   */
  #[Hook('node_view')]
  public function nodeView(array &$build, EntityInterface $entity, EntityViewDisplayInterface $display, string $view_mode): void {
    if ($view_mode !== 'full' || $entity->bundle() !== 'question' || !$entity->hasField(AcceptedAnswer::SOLVED_FIELD)) {
      return;
    }
    $account = \Drupal::currentUser();
    $viaAnswer = $this->accepted->get($entity) !== NULL;
    $manual = $this->accepted->isManuallySolved($entity);
    $isAsker = $account->isAuthenticated() && (int) $entity->getOwnerId() === (int) $account->id();
    $can = $account->isAuthenticated() && ($account->hasPermission(AcceptedAnswer::PERM_MODERATE) || ($isAsker && $account->hasPermission('accept answers')));
    $meta = new BubbleableMetadata();
    $url = '';
    if ($can && !$viaAnswer) {
      $generated = Url::fromRoute('dc_community.solved', ['node' => $entity->id(), 'value' => $manual ? 'open' : 'solved'])->toString(TRUE);
      $meta->addCacheableDependency($generated);
      $meta = $meta->merge(BubbleableMetadata::createFromObject($generated));
      $url = $generated->getGeneratedUrl();
    }
    $meta->addCacheContexts(['user']);
    $meta->addCacheTags(['node:' . $entity->id()]);
    $build['dc_status'] = [
      '#type' => 'component',
      '#component' => 'dc_theme:question-status',
      '#props' => ['solved' => $viaAnswer || $manual, 'via_answer' => $viaAnswer, 'toggle_url' => $url],
      '#weight' => -20,
    ];
    $meta->applyTo($build['dc_status']);
  }

  /**
   * Privacy: kein IP-Hash bei Votes dieser Community (Defense in Depth).
   */
  /**
   * Privacy: Drupal speichert pro Kommentar die IP-Adresse (hostname). Wir brauchen sie nicht.
   */
  #[Hook('comment_presave')]
  public function commentPresave(EntityInterface $comment): void {
    if ($comment->hasField('hostname')) {
      $comment->set('hostname', '');
    }
  }

  /**
   * Löschkonzept: Beim Löschen eines Kontos werden abgegebene Stimmen anonymisiert (user_id 0).
   *
   * Die Summen bleiben erhalten, der Personenbezug nicht. Danse löscht die
   * Benachrichtigungen selbst; user.data (Opt-in, Raum-ID, Abos) räumt das
   * User-Modul ab.
   */
  #[Hook('user_delete')]
  public function userDeleted(EntityInterface $account): void {
    $storage = \Drupal::entityTypeManager()->getStorage('vote');
    $ids = $storage->getQuery()->accessCheck(FALSE)->condition('user_id', $account->id())->execute();
    if (!$ids) {
      return;
    }
    $tags = [];
    foreach ($storage->loadMultiple($ids) as $vote) {
      if ($vote->getVotedEntityType() === 'comment') {
        $tags[] = self::cacheTag((int) $vote->getVotedEntityId());
      }
      $vote->setOwnerId(0);
      $vote->save();
    }
    Cache::invalidateTags($tags);
  }

  #[Hook('entity_presave')]
  public function votePresave($entity): void {
    if ($entity instanceof VoteInterface && $entity->bundle() === VoteManager::VOTE_TYPE) {
      $entity->set('vote_source', VoteManager::SOURCE);
    }
  }

}
