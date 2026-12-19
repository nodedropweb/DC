<?php

declare(strict_types=1);

namespace Drupal\dc_community;

/**
 * Erfolge mit drei Stufen (Bronze, Silber, Gold). Werden berechnet, nicht gespeichert.
 *
 * Es gibt keine Tabelle „wer hat was wann bekommen“: Aus den Kennzahlen des Nutzers
 * ergibt sich jederzeit, welche Stufe erreicht ist (ADR-0047). Die Schwellen stehen
 * an dieser einen Stelle.
 */
final class BadgeCalculator {

  public const TIER_NAMES = [1 => 'Bronze', 2 => 'Silber', 3 => 'Gold'];

  /**
   * Katalog: id => Name, Kennzahl, Einheit, Schwellen je Stufe.
   *
   * @return array<string, array{label:string, metric:string, unit:string, tiers:list<int>}>
   */
  public function catalog(): array {
    return [
      'answers' => ['label' => 'Antwortgeber', 'metric' => 'answers', 'unit' => 'Antworten geschrieben', 'tiers' => [1, 25, 100]],
      'solutions' => ['label' => 'Problemlöser', 'metric' => 'accepted', 'unit' => 'akzeptierte Antworten', 'tiers' => [1, 10, 50]],
      'recognition' => ['label' => 'Hilfsbereit', 'metric' => 'up', 'unit' => 'Upvotes erhalten', 'tiers' => [10, 100, 500]],
      'reputation' => ['label' => 'Angesehen', 'metric' => 'reputation', 'unit' => 'Reputation', 'tiers' => [100, 1000, 5000]],
      'questions' => ['label' => 'Fragesteller', 'metric' => 'questions', 'unit' => 'Fragen gestellt', 'tiers' => [1, 10, 50]],
      'loyalty' => ['label' => 'Treue', 'metric' => 'days', 'unit' => 'Tage Mitglied', 'tiers' => [30, 365, 1095]],
    ];
  }

  /**
   * Wert einer Kennzahl.
   */
  private function value(array $stats, int $reputation, string $metric): int {
    return $metric === 'reputation' ? $reputation : (int) ($stats[$metric] ?? 0);
  }

  /**
   * Erreichte Stufe (0 bis 3).
   */
  public function level(int $value, array $tiers): int {
    $level = 0;
    foreach ($tiers as $i => $need) {
      if ($value >= $need) {
        $level = $i + 1;
      }
    }
    return $level;
  }

  /**
   * Die verdienten Erfolge, je mit der höchsten erreichten Stufe.
   *
   * @return list<array{id:string,label:string,description:string,tier:int,tier_name:string}>
   */
  public function earned(array $stats, int $reputation): array {
    $badges = [];
    foreach ($this->catalog() as $id => $def) {
      $value = $this->value($stats, $reputation, $def['metric']);
      $level = $this->level($value, $def['tiers']);
      if ($level > 0) {
        $name = self::TIER_NAMES[$level];
        $badges[] = [
          'id' => $id,
          'label' => $def['label'] . ' · ' . $name,
          'description' => sprintf('%s – ab %d: %s', $name, $def['tiers'][$level - 1], $def['unit']),
          'tier' => $level,
          'tier_name' => $name,
        ];
      }
    }
    return $badges;
  }

  /**
   * Fortschritt für die Übersicht: alle Erfolge mit Stufen, Stand und nächstem Ziel.
   *
   * @return list<array<string,mixed>>
   */
  public function progress(array $stats, int $reputation): array {
    $items = [];
    foreach ($this->catalog() as $id => $def) {
      $value = $this->value($stats, $reputation, $def['metric']);
      $level = $this->level($value, $def['tiers']);
      $tiers = [];
      foreach ($def['tiers'] as $i => $need) {
        $tiers[] = ['name' => self::TIER_NAMES[$i + 1], 'threshold' => $need, 'reached' => $level > $i];
      }
      $items[] = [
        'id' => $id,
        'label' => $def['label'],
        'unit' => $def['unit'],
        'value' => $value,
        'level' => $level,
        'next' => $def['tiers'][$level] ?? NULL,
        'tiers' => $tiers,
      ];
    }
    return $items;
  }

}
