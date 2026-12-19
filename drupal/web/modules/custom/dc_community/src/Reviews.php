<?php

declare(strict_types=1);

namespace Drupal\dc_community;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Database\Connection;
use Drupal\Core\Session\AccountInterface;
use Drupal\dc_community\Drupalorg\Projects;

/**
 * Was die Moderation noch prüfen muss: angegebene Projekte und neue Handbuch-Beiträge.
 */
class Reviews {

  public const TAG = 'dc_community:review';

  public function __construct(private readonly Connection $database) {}

  /**
   * @return array{projects:int,guides:int}
   */
  public function counts(AccountInterface $account): array {
    $c = ['projects' => 0, 'guides' => 0];
    if ($account->hasPermission('grant badges') && $this->database->schema()->tableExists(Projects::TABLE)) {
      $c['projects'] = (int) $this->database->select(Projects::TABLE, 'p')->condition('p.verified', 0)->countQuery()->execute()->fetchField();
    }
    if ($account->hasPermission('review guides')) {
      $c['guides'] = (int) $this->database->select('node_field_data', 'n')->condition('n.type', 'guide')->condition('n.status', 0)
        ->condition('n.default_langcode', 1)->countQuery()->execute()->fetchField();
    }
    return $c;
  }

  public function total(AccountInterface $account): int {
    return array_sum($this->counts($account));
  }

  public function canReview(AccountInterface $account): bool {
    return $account->isAuthenticated() && ($account->hasPermission('grant badges') || $account->hasPermission('review guides'));
  }

  public static function access(AccountInterface $account): AccessResult {
    return AccessResult::allowedIf($account->isAuthenticated() && ($account->hasPermission('grant badges') || $account->hasPermission('review guides')))->cachePerPermissions();
  }

}
