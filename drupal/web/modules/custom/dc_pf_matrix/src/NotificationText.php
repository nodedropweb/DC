<?php

declare(strict_types=1);

namespace Drupal\dc_pf_matrix;

/**
 * Baut den datensparsamen Nachrichtentext (ADR-0012).
 *
 * Enthält nur Fragetitel und Link: weder Kommentartext noch Autorname.
 */
final class NotificationText {

  public const MAX_TITLE = 120;

  public static function reply(string $title, string $url): string {
    $title = self::clean($title);
    return $title === ''
      ? 'Neue Antwort bei Drupal Center: ' . $url
      : 'Neue Antwort auf „' . $title . '“: ' . $url;
  }

  /** Abzeichen oder Anerkennung: ohne Einzelheiten, die stehen in der Glocke auf der Seite. */
  public static function personal(string $url): string {
    return 'Neues für dich bei Drupal Center (Abzeichen oder Anerkennung): ' . $url;
  }

  /** Neue Frage: Titel und Link, ohne den Namen des Fragestellers (ADR-0012). */
  public static function question(string $title, string $url): string {
    $title = self::clean($title);
    return $title === ''
      ? 'Neue Frage bei Drupal Center, magst du antworten? ' . $url
      : 'Neue Frage bei Drupal Center: „' . $title . '“. Magst du antworten? ' . $url;
  }

  public static function generic(string $url): string {
    return 'Neue Benachrichtigung bei Drupal Center: ' . $url;
  }

  /** Entfernt Steuerzeichen/Zeilenumbrüche (kein Formatieren per Titel) und kürzt. */
  private static function clean(string $title): string {
    $title = preg_replace('/[\p{C}\s]+/u', ' ', $title) ?? '';
    $title = trim($title);
    return mb_strlen($title) > self::MAX_TITLE ? mb_substr($title, 0, self::MAX_TITLE - 1) . '…' : $title;
  }

}
