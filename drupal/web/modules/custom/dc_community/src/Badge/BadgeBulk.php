<?php

declare(strict_types=1);

namespace Drupal\dc_community\Badge;

use Drupal\Core\Database\Connection;
use Drupal\Core\Database\Query\SelectInterface;

/**
 * Mitglieder suchen und Abzeichen an viele auf einmal verleihen oder entziehen (Moderation, ADR-0061).
 *
 * Läuft ohne Zusatzmodul; die Vergabe selbst geht immer über {@see BadgeEngine} (Glocke, Cache und Hooks bleiben gleich).
 */
class BadgeBulk {

  /** Höchstzahl Mitglieder je Vorgang. */
  public const MAX = 5000;

  public function __construct(
    private readonly Connection $database,
    private readonly BadgeEngine $engine,
  ) {}

  /**
   * @param array{q?:string,role?:string,badge?:string,has?:string,status?:string} $f
   */
  private function select(array $f): SelectInterface {
    $f += ['q' => '', 'role' => '', 'badge' => '', 'has' => '', 'status' => 'active'];
    $q = $this->database->select('users_field_data', 'u')->condition('u.uid', 0, '>')->condition('u.default_langcode', 1);
    if ($f['status'] === 'active') {
      $q->condition('u.status', 1);
    }
    elseif ($f['status'] === 'blocked') {
      $q->condition('u.status', 0);
    }
    if ($f['q'] !== '') {
      $q->condition('u.name', '%' . $this->database->escapeLike($f['q']) . '%', 'LIKE');
    }
    if ($f['role'] !== '') {
      $q->innerJoin('user__roles', 'r', 'r.entity_id = u.uid AND r.roles_target_id = :role', [':role' => $f['role']]);
    }
    if ($f['badge'] !== '' && in_array($f['has'], ['0', '1'], TRUE) && isset(BadgeCatalog::all()[$f['badge']])) {
      $sub = $this->database->select(BadgeEngine::TABLE, 'a')->fields('a', ['uid'])->condition('a.badge', $f['badge']);
      $q->condition('u.uid', $sub, $f['has'] === '1' ? 'IN' : 'NOT IN');
    }
    return $q;
  }

  /**
   * Eine Seite Treffer samt Abzeichen je Mitglied.
   *
   * @param array<string,string> $f
   *
   * @return array{total:int,rows:array<int,array{uid:int,name:string,status:bool,badges:array<string,bool>}>}
   */
  public function members(array $f, int $page = 0, int $limit = 50): array {
    $count = $this->select($f);
    $count->addExpression('COUNT(DISTINCT u.uid)', 'n');
    $total = (int) $count->execute()->fetchField();
    $q = $this->select($f)->fields('u', ['uid', 'name', 'status'])->orderBy('u.name')->range(max(0, $page) * $limit, $limit);
    $rows = [];
    foreach ($q->execute() as $r) {
      $rows[(int) $r->uid] = ['uid' => (int) $r->uid, 'name' => (string) $r->name, 'status' => (bool) $r->status, 'badges' => []];
    }
    if ($rows && $this->engine->isReady()) {
      $a = $this->database->select(BadgeEngine::TABLE, 'a')->fields('a', ['uid', 'badge', 'manual'])->condition('a.uid', array_keys($rows), 'IN')->execute();
      foreach ($a as $b) {
        $rows[(int) $b->uid]['badges'][(string) $b->badge] = (bool) $b->manual;
      }
    }
    return ['total' => $total, 'rows' => $rows];
  }

  /**
   * Alle Treffer (nur Konten-IDs), höchstens {@see self::MAX}.
   *
   * @param array<string,string> $f
   *
   * @return list<int>
   */
  public function matchingUids(array $f): array {
    $q = $this->select($f)->fields('u', ['uid'])->orderBy('u.uid')->range(0, self::MAX);
    return array_map('intval', $q->execute()->fetchCol());
  }

  /**
   * Verleiht oder entzieht Abzeichen an Konten.
   *
   * @param list<int> $uids
   * @param list<string> $badges
   * @param string $op
   *   „grant“ oder „revoke“.
   *
   * @return array{changed:int,unchanged:int,members:int}
   */
  public function apply(array $uids, array $badges, string $op): array {
    $uids = array_slice(array_values(array_unique(array_filter(array_map('intval', $uids), static fn (int $u): bool => $u > 0))), 0, self::MAX);
    $defs = BadgeCatalog::all();
    $badges = array_values(array_unique(array_filter($badges, static fn ($b): bool => is_string($b) && isset($defs[$b]))));
    $changed = 0;
    $unchanged = 0;
    $members = [];
    if ($op === 'grant') {
      $active = $uids ? array_map('intval', $this->database->select('users_field_data', 'u')->fields('u', ['uid'])->condition('u.uid', $uids, 'IN')->condition('u.status', 1)->execute()->fetchCol()) : [];
      $uids = array_values(array_intersect($uids, $active));
    }
    foreach ($uids as $uid) {
      foreach ($badges as $badge) {
        $did = $op === 'grant' ? $this->engine->award($uid, $badge, TRUE) : ($op === 'revoke' && $this->engine->revoke($uid, $badge));
        if ($did) {
          $changed++;
          $members[$uid] = TRUE;
        }
        else {
          $unchanged++;
        }
      }
    }
    return ['changed' => $changed, 'unchanged' => $unchanged, 'members' => count($members)];
  }

}
