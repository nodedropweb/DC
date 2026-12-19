<?php

declare(strict_types=1);

namespace Drupal\dc_community\Drupalorg;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Database\Connection;
use Drupal\dc_community\Badge\BadgeEngine;
use Drupal\user\UserDataInterface;

/**
 * Freiwillige Angaben zum drupal.org-Profil und zu eigenen Projekten (ADR-0051).
 *
 * Die Angaben sind zuerst nur Behauptungen des Mitglieds. Erst wenn die Moderation ein
 * Projekt bestätigt, zählt es für Abzeichen. Es werden nur öffentliche Namen und Adressen
 * gespeichert; drupal.org wird nicht abgefragt.
 */
class Projects {

  public const TABLE = 'dc_user_project';
  public const MAX = 20;
  public const KINDS = ['module' => 'Modul', 'theme' => 'Theme', 'distribution' => 'Distribution', 'other' => 'Anderes Projekt'];
  public const ROLES = ['maintainer' => 'Maintainer', 'contributor' => 'Mitwirkende'];

  public function __construct(
    private readonly Connection $database,
    private readonly UserDataInterface $userData,
    private readonly BadgeEngine $badges,
  ) {}

  public function isReady(): bool {
    return $this->database->schema()->tableExists(self::TABLE);
  }

  public static function validUsername(string $name): bool {
    return (bool) preg_match('/^[A-Za-z0-9][A-Za-z0-9 ._-]{0,59}$/', $name);
  }

  public static function profileUrl(string $name): string {
    return 'https://www.drupal.org/u/' . rawurlencode(strtolower(str_replace(' ', '-', $name)));
  }

  public function username(int $uid): string {
    return (string) ($this->userData->get('dc_community', $uid, 'drupalorg') ?? '');
  }

  public function setUsername(int $uid, string $name): void {
    $name = trim($name);
    if ($name === '') {
      $this->userData->delete('dc_community', $uid, 'drupalorg');
    }
    elseif (self::validUsername($name)) {
      $this->userData->set('dc_community', $uid, 'drupalorg', $name);
    }
    Cache::invalidateTags([BadgeEngine::userTag($uid)]);
  }

  /**
   * Erkennt eine Projektadresse auf drupal.org.
   *
   * @return array{machine:string,url:string}|null
   */
  public static function parseProjectUrl(string $url): ?array {
    $parts = parse_url(trim($url));
    if (!$parts || ($parts['scheme'] ?? '') !== 'https' || !in_array($host = strtolower($parts['host'] ?? ''), ['www.drupal.org', 'drupal.org', 'classic.drupal.org'], TRUE) || isset($parts['user'])) {
      return NULL;
    }
    if (!preg_match('#^/project/([a-z0-9_]{1,80})/?$#', $parts['path'] ?? '', $m)) {
      return NULL;
    }
    // Während der Umstellung gelten auch Adressen der klassischen Seite; die Adresse bleibt, wie angegeben.
    return ['machine' => $m[1], 'url' => 'https://' . ($host === 'classic.drupal.org' ? 'classic.drupal.org' : 'www.drupal.org') . '/project/' . $m[1]];
  }

  /**
   * @return list<array<string,mixed>>
   */
  public function list(int $uid, bool $verifiedOnly = FALSE): array {
    if (!$this->isReady()) {
      return [];
    }
    $q = $this->database->select(self::TABLE, 'p')->fields('p')->condition('p.uid', $uid)->orderBy('p.id');
    if ($verifiedOnly) {
      $q->condition('p.verified', 1);
    }
    return array_map(static fn ($r): array => (array) $r, $q->execute()->fetchAll());
  }

  /**
   * @return string|null
   *   Fehlermeldung oder NULL bei Erfolg.
   */
  public function add(int $uid, string $url, string $kind, string $role): ?string {
    $p = self::parseProjectUrl($url);
    if (!$p) {
      return 'Bitte eine Projektadresse der Form https://www.drupal.org/project/name angeben.';
    }
    if (!isset(self::KINDS[$kind]) || !isset(self::ROLES[$role])) {
      return 'Art oder Rolle ist ungültig.';
    }
    if (count($this->list($uid)) >= self::MAX) {
      return 'Es sind höchstens ' . self::MAX . ' Projekte möglich.';
    }
    foreach ($this->list($uid) as $row) {
      if ($row['title'] === $p['machine']) {
        return 'Dieses Projekt ist schon eingetragen.';
      }
    }
    $this->database->insert(self::TABLE)->fields([
      'uid' => $uid, 'title' => $p['machine'], 'url' => $p['url'], 'kind' => $kind, 'role' => $role, 'verified' => 0, 'verified_at' => 0,
    ])->execute();
    Cache::invalidateTags([BadgeEngine::userTag($uid)]);
    return NULL;
  }

  public function remove(int $uid, int $id): void {
    $this->database->delete(self::TABLE)->condition('uid', $uid)->condition('id', $id)->execute();
    Cache::invalidateTags([BadgeEngine::userTag($uid)]);
  }

  /**
   * Offene und bestätigte Projekte für die Moderation.
   *
   * @return list<array<string,mixed>>
   */
  public function queue(bool $pendingOnly = TRUE): array {
    if (!$this->isReady()) {
      return [];
    }
    $q = $this->database->select(self::TABLE, 'p')->fields('p');
    $q->innerJoin('users_field_data', 'u', 'u.uid = p.uid AND u.default_langcode = 1');
    $q->addField('u', 'name', 'user_name');
    if ($pendingOnly) {
      $q->condition('p.verified', 0);
    }
    $q->orderBy('p.id');
    return array_map(static fn ($r): array => (array) $r, $q->execute()->fetchAll());
  }

  /**
   * Bestätigt ein Projekt und vergibt die zugehörigen Abzeichen.
   */
  public function verify(int $id): bool {
    $row = $this->database->select(self::TABLE, 'p')->fields('p')->condition('p.id', $id)->execute()->fetchAssoc();
    if (!$row) {
      return FALSE;
    }
    $this->database->update(self::TABLE)->fields(['verified' => 1, 'verified_at' => time()])->condition('id', $id)->execute();
    $uid = (int) $row['uid'];
    $this->badges->award($uid, 'contributor', TRUE);
    if ($row['role'] === 'maintainer' && $row['kind'] === 'module') {
      $this->badges->award($uid, 'modulautor', TRUE);
    }
    if ($row['role'] === 'maintainer' && $row['kind'] === 'theme') {
      $this->badges->award($uid, 'themeautor', TRUE);
    }
    Cache::invalidateTags([BadgeEngine::userTag($uid)]);
    return TRUE;
  }

  public function deleteForUser(int $uid): void {
    if ($this->isReady()) {
      $this->database->delete(self::TABLE)->condition('uid', $uid)->execute();
    }
  }

  /**
   * @return array<string,mixed>
   */
  public function exportForUser(int $uid): array {
    return [
      'drupalorg_benutzername' => $this->username($uid),
      'projekte' => array_map(static fn (array $r): array => [
        'adresse' => $r['url'], 'art' => $r['kind'], 'rolle' => $r['role'], 'bestaetigt' => (bool) $r['verified'],
      ], $this->list($uid)),
    ];
  }

}
