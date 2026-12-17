<?php

declare(strict_types=1);

namespace Drupal\dc_community\Hook;

use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\dc_community\AcceptedAnswer;
use Drupal\dc_community\VoteManager;
use Drupal\votingapi\VoteInterface;

/**
 * Basisfeld für die akzeptierte Antwort und IP-Hash-Verzicht bei Votes.
 */
final class CommunityHooks {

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
