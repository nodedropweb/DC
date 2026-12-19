<?php

declare(strict_types=1);

namespace Drupal\dc_bell;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\node\NodeInterface;
use Drupal\user\UserDataInterface;

/**
 * Wer welche Kategorien verfolgt und ob jemand alle neuen Fragen gemeldet bekommen möchte (ADR-0058).
 *
 * Gespeichert wird nur ein Schalter je Kategorie im bestehenden Abo-Speicher von Danse
 * (`user.data`, Modul `danse`); nichts Zusätzliches, keine eigene Tabelle.
 */
class QuestionFollow {

  public const ALL = 'dcq-all';

  public function __construct(
    private readonly UserDataInterface $userData,
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

  public static function categoryKey(int $tid): string {
    return 'dccat-' . $tid;
  }

  public function isFollowingCategory(int $uid, int $tid): bool {
    return $uid > 0 && (bool) $this->userData->get('danse', $uid, self::categoryKey($tid));
  }

  public function setCategory(int $uid, int $tid, bool $follow): void {
    if ($uid <= 0) {
      return;
    }
    $follow
      ? $this->userData->set('danse', $uid, self::categoryKey($tid), 1)
      : $this->userData->delete('danse', $uid, self::categoryKey($tid));
  }

  public function wantsAll(int $uid): bool {
    return $uid > 0 && (bool) $this->userData->get('danse', $uid, self::ALL);
  }

  public function setAll(int $uid, bool $all): void {
    if ($uid <= 0) {
      return;
    }
    $all ? $this->userData->set('danse', $uid, self::ALL, 1) : $this->userData->delete('danse', $uid, self::ALL);
  }

  /**
   * @return int[]
   *   Kategorien, denen das Konto folgt.
   */
  public function followedCategories(int $uid): array {
    $tids = [];
    foreach ((array) $this->userData->get('danse', $uid) as $key => $value) {
      if ($value && str_starts_with((string) $key, 'dccat-')) {
        $tids[] = (int) substr((string) $key, 6);
      }
    }
    sort($tids);
    return $tids;
  }

  /**
   * Kategorie der Frage und alle übergeordneten (wer „Module“ folgt, bekommt auch „Views“).
   *
   * @return int[]
   */
  public function categoryChain(NodeInterface $node): array {
    if (!$node->hasField('field_category') || $node->get('field_category')->isEmpty()) {
      return [];
    }
    $storage = $this->entityTypeManager->getStorage('taxonomy_term');
    $tids = [];
    foreach ($node->get('field_category')->getValue() as $item) {
      $tid = (int) ($item['target_id'] ?? 0);
      if ($tid > 0) {
        $tids[$tid] = $tid;
        foreach ($storage->loadAllParents($tid) as $parent) {
          $tids[(int) $parent->id()] = (int) $parent->id();
        }
      }
    }
    return array_values($tids);
  }

}
