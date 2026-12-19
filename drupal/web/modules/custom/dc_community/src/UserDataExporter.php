<?php

declare(strict_types=1);

namespace Drupal\dc_community;

use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\dc_community\Badge\BadgeEngine;
use Drupal\dc_community\Drupalorg\Projects;

/**
 * Stellt alle zu einem Konto gespeicherten personenbezogenen Daten zusammen.
 *
 * Grundlage für Auskunft (Art. 15 DSGVO) und Datenübertragbarkeit (Art. 20).
 * Siehe docs/datenschutz/betroffenenrechte.md.
 */
class UserDataExporter {

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly Connection $database,
    private readonly Reputation $reputation,
    private readonly ?BadgeEngine $badges = NULL,
    private readonly ?Projects $projects = NULL,
  ) {}

  /**
   * @return array<string, mixed>|null
   *   NULL, wenn es das Konto nicht gibt.
   */
  public function export(int $uid): ?array {
    $user = $this->entityTypeManager->getStorage('user')->load($uid);
    if ($user === NULL || $uid === 0) {
      return NULL;
    }
    $profile = [];
    foreach ($user->getFields(FALSE) as $name => $field) {
      if (str_starts_with($name, 'field_')) {
        $profile[$name] = $field->getValue();
      }
    }
    $posts = [];
    foreach ($this->entityTypeManager->getStorage('node')->loadByProperties(['uid' => $uid]) as $node) {
      $posts[] = ['art' => 'Beitrag', 'id' => (int) $node->id(), 'typ' => $node->bundle(), 'titel' => $node->label(), 'erstellt' => (int) $node->getCreatedTime()];
    }
    foreach ($this->entityTypeManager->getStorage('comment')->loadByProperties(['uid' => $uid]) as $comment) {
      $posts[] = [
        'art' => 'Antwort', 'id' => (int) $comment->id(), 'zu' => $comment->getCommentedEntityTypeId() . ':' . $comment->getCommentedEntityId(),
        'erstellt' => (int) $comment->getCreatedTime(), 'text' => $comment->hasField('comment_body') ? $comment->get('comment_body')->value : NULL,
      ];
    }
    $votes = [];
    foreach ($this->entityTypeManager->getStorage('vote')->loadByProperties(['user_id' => $uid]) as $vote) {
      $votes[] = ['ziel' => $vote->getVotedEntityType() . ':' . $vote->getVotedEntityId(), 'wert' => (int) $vote->getValue(), 'zeit' => (int) $vote->getCreatedTime()];
    }
    $settings = [];
    $rows = $this->database->select('users_data', 'd')->fields('d', ['module', 'name', 'value', 'serialized'])
      ->condition('uid', $uid)->execute();
    foreach ($rows as $row) {
      $settings[$row->module][$row->name] = $row->serialized ? unserialize($row->value, ['allowed_classes' => FALSE]) : $row->value;
    }
    return [
      'konto' => [
        'id' => $uid,
        'benutzername' => $user->getAccountName(),
        'email' => $user->getEmail(),
        'aktiv' => $user->isActive(),
        'registriert' => (int) $user->getCreatedTime(),
        'letzter_login' => (int) $user->getLastLoginTime(),
        'rollen' => $user->getRoles(TRUE),
        'sprache' => $user->getPreferredLangcode(),
      ],
      'profil' => $profile,
      'beitraege' => $posts,
      'stimmen' => $votes,
      'reputation' => ['punkte' => $this->reputation->forUser($uid)] + $this->reputation->stats($uid),
      'drupalorg' => $this->projects ? $this->projects->exportForUser($uid) : [],
      'bestenliste_ausgeblendet' => \Drupal::service('dc_community.leaderboard')->isHidden($uid),
      'abzeichen' => $this->badges ? $this->badges->exportForUser($uid) : [],
      'einstellungen_und_abos' => $settings,
    ];
  }

}
