<?php

declare(strict_types=1);

namespace Drupal\dc_community\Badge;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Database\IntegrityConstraintViolationException;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\Core\Url;
use Drupal\user\UserDataInterface;

/**
 * Abzeichen vergeben, entziehen und abfragen (ADR-0051).
 *
 * Gespeichert wird je Vergabe nur: Konto, Abzeichen, Zeitpunkt und ob die Moderation es
 * vergeben hat. Die Vergaben gehören zu den Kontodaten (Auskunft, Löschung).
 */
class BadgeEngine {

  public const TABLE = 'dc_badge_award';
  public const TAG_ALL = 'dc_community:badges';

  private ?bool $ready = NULL;

  public function __construct(
    private readonly Connection $database,
    private readonly ConfigFactoryInterface $configFactory,
    private readonly BadgeStats $stats,
    private readonly FileUrlGeneratorInterface $fileUrl,
    private readonly ModuleExtensionList $modules,
    private readonly ?UserDataInterface $userData = NULL,
  ) {}

  public static function userTag(int $uid): string {
    return self::TAG_ALL . ':' . $uid;
  }

  /**
   * Die Tabelle gibt es erst nach Installation oder Update.
   */
  public function isReady(): bool {
    if ($this->ready !== TRUE) {
      $this->ready = $this->database->schema()->tableExists(self::TABLE);
    }
    return $this->ready;
  }

  /**
   * Alle Abzeichen mit Einstellungen der Administration (aktiv, Name, Text, Bild).
   *
   * @return array<string, array<string,mixed>>
   */
  public function definitions(): array {
    $over = $this->configFactory->get('dc_community.badges')->get('badges') ?? [];
    $path = $this->modules->getPath('dc_community');
    $defs = [];
    foreach (BadgeCatalog::all() as $id => $def) {
      $o = $over[$id] ?? [];
      $custom = !empty($o['image_uri']);
      $defs[$id] = [
        'id' => $id,
        'label' => !empty($o['label']) ? (string) $o['label'] : $def['label'],
        'description' => !empty($o['description']) ? (string) $o['description'] : $def['description'],
        'default_label' => $def['label'],
        'default_description' => $def['description'],
        'enabled' => $o['enabled'] ?? TRUE,
        'type' => $def['type'],
        'type_name' => BadgeCatalog::TYPE_NAMES[$def['type']],
        'group' => $def['group'],
        'group_label' => BadgeCatalog::GROUPS[$def['group']],
        'kind' => $def['kind'],
        'rule' => $def['rule'],
        'custom_image' => $custom,
        'image_uri' => $custom ? (string) $o['image_uri'] : '',
        'image' => $custom
          ? $this->fileUrl->generateString((string) $o['image_uri'])
          : Url::fromUri('base:' . $path . '/badges/art/' . $id . '.svg')->toString(),
        'url' => Url::fromRoute('dc_community.badge', ['badge' => $id])->toString(),
      ];
    }
    return $defs;
  }

  /**
   * IDs der Abzeichen, die ein Konto schon hat.
   *
   * @return array<string,int>
   *   Abzeichen => Zeitpunkt.
   */
  public function awardedMap(int $uid): array {
    if (!$this->isReady()) {
      return [];
    }
    $rows = $this->database->select(self::TABLE, 'a')->fields('a', ['badge', 'awarded'])->condition('a.uid', $uid)->orderBy('a.awarded', 'DESC')->execute();
    $map = [];
    foreach ($rows as $row) {
      $map[$row->badge] = (int) $row->awarded;
    }
    return $map;
  }

  /**
   * Prüft die automatischen Regeln und vergibt, was neu erreicht ist.
   *
   * @return list<string>
   *   Neu vergebene Abzeichen.
   */
  public function evaluate(int $uid): array {
    if ($uid <= 0 || !$this->isReady()) {
      return [];
    }
    $active = (bool) $this->database->select('users_field_data', 'u')->fields('u', ['uid'])->condition('u.uid', $uid)->condition('u.status', 1)->range(0, 1)->execute()->fetchField();
    if (!$active) {
      return [];
    }
    $have = $this->awardedMap($uid);
    $todo = array_filter($this->definitions(), static fn (array $d): bool => $d['enabled'] && $d['kind'] === 'rule' && !isset($have[$d['id']]));
    if (!$todo) {
      return [];
    }
    $metrics = $this->stats->forUser($uid);
    $new = [];
    foreach ($todo as $id => $def) {
      foreach ($def['rule'] as [$metric, $min]) {
        if (($metrics[$metric] ?? 0) < $min) {
          continue 2;
        }
      }
      if ($this->award($uid, $id, FALSE)) {
        $new[] = $id;
      }
    }
    return $new;
  }

  /**
   * Vergibt ein Abzeichen (einmal je Konto).
   *
   * @return bool
   *   TRUE, wenn neu vergeben.
   */
  public function award(int $uid, string $badge, bool $manual): bool {
    if ($uid <= 0 || !$this->isReady() || !isset(BadgeCatalog::all()[$badge])) {
      return FALSE;
    }
    if (isset($this->awardedMap($uid)[$badge])) {
      return FALSE;
    }
    try {
      $this->database->insert(self::TABLE)->fields(['uid' => $uid, 'badge' => $badge, 'awarded' => time(), 'manual' => $manual ? 1 : 0])->execute();
    }
    catch (IntegrityConstraintViolationException) {
      return FALSE;
    }
    Cache::invalidateTags([self::TAG_ALL, self::userTag($uid)]);
    // Andere Module (Glocke, Matrix) erfahren so von der Vergabe, ohne dass dieses Modul sie kennt.
    \Drupal::moduleHandler()->invokeAll('dc_badge_awarded', [$uid, $badge, $manual]);
    return TRUE;
  }

  /**
   * Entzieht ein Abzeichen (Moderation).
   */
  public function revoke(int $uid, string $badge): bool {
    if (!$this->isReady()) {
      return FALSE;
    }
    $n = $this->database->delete(self::TABLE)->condition('uid', $uid)->condition('badge', $badge)->execute();
    if ($n) {
      Cache::invalidateTags([self::TAG_ALL, self::userTag($uid)]);
    }
    return (bool) $n;
  }

  /**
   * Abzeichen eines Kontos für die Profilseite (aktive, neueste zuerst).
   *
   * @return list<array<string,mixed>>
   */
  public function forUser(int $uid, bool $publicView = TRUE): array {
    $defs = $this->definitions();
    $hidden = $publicView ? $this->hiddenFor($uid) : [];
    $out = [];
    foreach ($this->awardedMap($uid) as $id => $when) {
      if (isset($defs[$id]) && $defs[$id]['enabled'] && !in_array($id, $hidden, TRUE)) {
        $out[] = $defs[$id] + ['awarded' => $when];
      }
    }
    return $out;
  }

  /**
   * Abzeichen, die das Mitglied in seinem öffentlichen Profil ausgeblendet hat.
   *
   * @return list<string>
   */
  public function hiddenFor(int $uid): array {
    $value = $this->userData ? $this->userData->get('dc_community', $uid, 'hidden_badges') : NULL;
    return is_array($value) ? array_values(array_map('strval', $value)) : [];
  }

  /**
   * @param list<string> $ids
   */
  public function setHidden(int $uid, array $ids): void {
    if (!$this->userData) {
      return;
    }
    $ids = array_values(array_intersect($ids, array_keys(BadgeCatalog::all())));
    $ids ? $this->userData->set('dc_community', $uid, 'hidden_badges', $ids) : $this->userData->delete('dc_community', $uid, 'hidden_badges');
    Cache::invalidateTags([self::userTag($uid)]);
  }

  /**
   * Wie oft jedes Abzeichen vergeben wurde (nur Zahlen, keine Namen).
   *
   * @return array<string,int>
   */
  public function counts(): array {
    if (!$this->isReady()) {
      return [];
    }
    $q = $this->database->select(self::TABLE, 'a')->fields('a', ['badge']);
    $q->addExpression('COUNT(*)', 'n');
    $q->groupBy('a.badge');
    $counts = [];
    foreach ($q->execute() as $row) {
      $counts[$row->badge] = (int) $row->n;
    }
    return $counts;
  }

  /**
   * Löscht alle Vergaben eines Kontos (Kontolöschung).
   */
  public function deleteForUser(int $uid): void {
    if ($this->isReady()) {
      $this->database->delete(self::TABLE)->condition('uid', $uid)->execute();
      Cache::invalidateTags([self::TAG_ALL, self::userTag($uid)]);
    }
  }

  /**
   * Für Auskunft und Datenübertragbarkeit.
   *
   * @return list<array<string,mixed>>
   */
  public function exportForUser(int $uid): array {
    if (!$this->isReady()) {
      return [];
    }
    $out = [];
    $rows = $this->database->select(self::TABLE, 'a')->fields('a', ['badge', 'awarded', 'manual'])->condition('a.uid', $uid)->orderBy('a.awarded')->execute();
    foreach ($rows as $row) {
      $out[] = ['abzeichen' => $row->badge, 'verliehen' => (int) $row->awarded, 'von_der_moderation' => (bool) $row->manual];
    }
    return $out;
  }

  /**
   * Die nächsten aktiven Konten nach einer Konto-ID (für den Abgleich per Cron).
   *
   * @return list<int>
   */
  public function activeUidsAfter(int $uid, int $limit): array {
    return array_map('intval', $this->database->select('users_field_data', 'u')->fields('u', ['uid'])
      ->condition('u.uid', $uid, '>')->condition('u.status', 1)->orderBy('u.uid')->range(0, $limit)->execute()->fetchCol());
  }

}
