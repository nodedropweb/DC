<?php

declare(strict_types=1);

namespace Drupal\dc_forum;

/**
 * Lesbare, deutsche Zeitangaben („vor 3 Std.“) ohne Locale-Abhängigkeit.
 */
final class RelativeTime {

  public static function format(int $timestamp, int $now): string {
    $diff = max(0, $now - $timestamp);
    if ($diff < 60) {
      return 'gerade eben';
    }
    if ($diff < 3600) {
      return 'vor ' . intdiv($diff, 60) . ' Min.';
    }
    if ($diff < 86400) {
      return 'vor ' . intdiv($diff, 3600) . ' Std.';
    }
    $days = intdiv($diff, 86400);
    if ($days === 1) {
      return 'gestern';
    }
    if ($days < 14) {
      return "vor $days Tagen";
    }
    if ($days < 60) {
      return 'vor ' . intdiv($days, 7) . ' Wochen';
    }
    if ($days < 730) {
      return 'vor ' . intdiv($days, 30) . ' Monaten';
    }
    return 'vor ' . intdiv($days, 365) . ' Jahren';
  }

}
