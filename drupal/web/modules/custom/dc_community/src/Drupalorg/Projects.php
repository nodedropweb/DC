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
  public const L10N = 'translation';
  // Stufen für „Übersetzer“: Bronze, Silber, Gold.
  public const L10N_TIERS = ['uebersetzer' => 1, 'uebersetzer_silber' => 1000, 'uebersetzer_gold' => 10000];

  /**
   * Alle Arten, auch die Übersetzung.
   *
   * @return array<string,string>
   */
  public static function allKinds(): array {
    return self::KINDS + [self::L10N => 'Übersetzung'];
  }

  /**
   * Erkennt ein Profil auf localize.drupal.org (Form /user/<Nummer>).
   *
   * @return array{machine:string,url:string}|null
   */
  public static function parseLocalizeUrl(string $url): ?array {
    $parts = parse_url(trim($url));
    if (!$parts || ($parts['scheme'] ?? '') !== 'https' || strtolower($parts['host'] ?? '') !== 'localize.drupal.org' || isset($parts['user']) || isset($parts['port'])) {
      return NULL;
    }
    if (!preg_match('#^/user/([1-9][0-9]{0,9})/?$#', $parts['path'] ?? '', $m)) {
      return NULL;
    }
    return ['machine' => 'localize-' . $m[1], 'url' => 'https://localize.drupal.org/user/' . $m[1]];
  }

  public function __construct(
    private readonly Connection $database,
    private readonly UserDataInterface $userData,
    private readonly BadgeEngine $badges,
  ) {}

  public function isReady(): bool {
    return $this->database->schema()->tableExists(self::TABLE);
  }

  /**
   * Zwischengespeicherte Seiten (Profil, Karte, Kopfzeile der Moderation) auffrischen.
   */
  private function touch(int $uid): void {
    Cache::invalidateTags([BadgeEngine::userTag($uid), 'dc_community:review']);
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
    $this->touch($uid);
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
    $this->touch($uid);
    return NULL;
  }

  /**
   * Trägt das localize.drupal.org-Profil ein (höchstens eines je Mitglied).
   *
   * @return string|null
   *   Fehlermeldung oder NULL bei Erfolg.
   */
  public function addTranslation(int $uid, string $url): ?string {
    $p = self::parseLocalizeUrl($url);
    if (!$p) {
      return 'Bitte eine Adresse der Form https://localize.drupal.org/user/123456 angeben.';
    }
    foreach ($this->list($uid) as $row) {
      if ($row['kind'] === self::L10N) {
        return 'Es ist schon ein Übersetzer-Profil eingetragen. Entfernen Sie es zuerst, um ein anderes anzugeben.';
      }
    }
    $this->database->insert(self::TABLE)->fields([
      'uid' => $uid, 'title' => $p['machine'], 'url' => $p['url'], 'kind' => self::L10N, 'role' => 'contributor', 'verified' => 0, 'verified_at' => 0, 'amount' => 0,
    ])->execute();
    $this->touch($uid);
    return NULL;
  }

  /**
   * @return array<string,mixed>|null
   */
  public function find(int $id): ?array {
    if (!$this->isReady()) {
      return NULL;
    }
    $row = $this->database->select(self::TABLE, 'p')->fields('p')->condition('p.id', $id)->execute()->fetchAssoc();
    return $row ?: NULL;
  }

  /**
   * Das Mitglied ändert Art oder Rolle seines Projekts; eine Bestätigung muss dann neu erfolgen.
   *
   * @return bool
   *   TRUE, wenn sich etwas geändert hat.
   */
  public function changeByOwner(int $uid, int $id, string $kind, string $role): bool {
    $row = $this->find($id);
    if (!$row || $row['kind'] === self::L10N || (int) $row['uid'] !== $uid || !isset(self::KINDS[$kind]) || !isset(self::ROLES[$role])) {
      return FALSE;
    }
    if ($row['kind'] === $kind && $row['role'] === $role) {
      return FALSE;
    }
    $this->database->update(self::TABLE)->fields(['kind' => $kind, 'role' => $role, 'verified' => 0, 'verified_at' => 0])->condition('id', $id)->execute();
    $this->touch($uid);
    return TRUE;
  }

  /**
   * Die Moderation ändert Art, Rolle und Bestätigung.
   *
   * Beim Zurücknehmen der Bestätigung bleiben vergebene Abzeichen bestehen; sie werden
   * bei Bedarf von Hand entzogen.
   */
  public function changeByModerator(int $id, string $kind, string $role, bool $verified, int $amount = 0): bool {
    $row = $this->find($id);
    if (!$row) {
      return FALSE;
    }
    if ($row['kind'] === self::L10N) {
      // Eine Übersetzung bleibt eine Übersetzung; die Moderation trägt nur die gesehene Zahl ein.
      $this->database->update(self::TABLE)->fields(['amount' => max(0, min($amount, 100000000))])->condition('id', $id)->execute();
    }
    else {
      if (!isset(self::KINDS[$kind]) || !isset(self::ROLES[$role])) {
        return FALSE;
      }
      $this->database->update(self::TABLE)->fields(['kind' => $kind, 'role' => $role])->condition('id', $id)->execute();
    }
    if ($verified) {
      $this->verify($id);
    }
    else {
      $this->database->update(self::TABLE)->fields(['verified' => 0, 'verified_at' => 0])->condition('id', $id)->execute();
    }
    $this->touch((int) $row['uid']);
    return TRUE;
  }

  public function removeById(int $id): void {
    $row = $this->find($id);
    if ($row) {
      $this->database->delete(self::TABLE)->condition('id', $id)->execute();
      $this->touch((int) $row['uid']);
    }
  }

  public function remove(int $uid, int $id): void {
    $this->database->delete(self::TABLE)->condition('uid', $uid)->condition('id', $id)->execute();
    $this->touch($uid);
  }

  /**
   * Offene und bestätigte Projekte für die Moderation.
   *
   * @param array<string,string> $filter
   *   Schlüssel status (offen, bestaetigt, alle), kind, role, q.
   *
   * @return list<array<string,mixed>>
   */
  public function queue(bool $pendingOnly = TRUE, array $filter = []): array {
    if (!$this->isReady()) {
      return [];
    }
    $q = $this->database->select(self::TABLE, 'p')->fields('p');
    $q->innerJoin('users_field_data', 'u', 'u.uid = p.uid AND u.default_langcode = 1');
    $q->addField('u', 'name', 'user_name');
    $status = (string) ($filter['status'] ?? '');
    if ($pendingOnly || $status === 'offen') {
      $q->condition('p.verified', 0);
    }
    elseif ($status === 'bestaetigt') {
      $q->condition('p.verified', 1);
    }
    if (isset(self::allKinds()[(string) ($filter['kind'] ?? '')])) {
      $q->condition('p.kind', (string) $filter['kind']);
    }
    if (isset(self::ROLES[(string) ($filter['role'] ?? '')])) {
      $q->condition('p.role', (string) $filter['role']);
    }
    $text = trim((string) ($filter['q'] ?? ''));
    if ($text !== '') {
      $like = '%' . $this->database->escapeLike($text) . '%';
      $q->condition($q->orConditionGroup()->condition('u.name', $like, 'LIKE')->condition('p.title', $like, 'LIKE'));
    }
    $q->orderBy('p.verified')->orderBy('p.id');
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
    if ($row['kind'] === self::L10N) {
      // Die Moderation hat die Zahl am öffentlichen Profil gesehen; die Stufen ergeben sich daraus.
      $amount = (int) $this->database->select(self::TABLE, 'p')->fields('p', ['amount'])->condition('p.id', $id)->execute()->fetchField();
      foreach (self::L10N_TIERS as $badge => $min) {
        if ($amount >= $min) {
          $this->badges->award($uid, $badge, TRUE);
        }
      }
      $this->touch($uid);
      return TRUE;
    }
    $this->badges->award($uid, 'contributor', TRUE);
    if ($row['role'] === 'maintainer' && $row['kind'] === 'module') {
      $this->badges->award($uid, 'modulautor', TRUE);
    }
    if ($row['role'] === 'maintainer' && $row['kind'] === 'theme') {
      $this->badges->award($uid, 'themeautor', TRUE);
    }
    $this->touch($uid);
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
        'adresse' => $r['url'], 'art' => $r['kind'], 'rolle' => $r['role'], 'bestaetigt' => (bool) $r['verified'], 'anzahl' => (int) ($r['amount'] ?? 0),
      ], $this->list($uid)),
    ];
  }

}
