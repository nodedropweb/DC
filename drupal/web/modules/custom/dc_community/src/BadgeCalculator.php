<?php

declare(strict_types=1);

namespace Drupal\dc_community;

/**
 * Reine Regeln für Badges. Badges werden berechnet, nicht gespeichert.
 *
 * Die Schwellen stehen hier an einer Stelle; Texte sind deutsch, weil sie
 * direkt im Profil erscheinen.
 */
final class BadgeCalculator {

  /**
   * Badge-Definitionen: id => [Name, Beschreibung, Prüfung].
   *
   * @return array<string, array{label:string, description:string, earned:callable}>
   */
  private function definitions(): array {
    return [
      'first_answer' => [
        'label' => 'Erste Antwort',
        'description' => 'Hat die erste Antwort geschrieben.',
        'earned' => static fn (array $s, int $rep): bool => $s['answers'] >= 1,
      ],
      'problem_solver' => [
        'label' => 'Problemlöser',
        'description' => 'Eine Antwort wurde als Lösung akzeptiert.',
        'earned' => static fn (array $s, int $rep): bool => $s['accepted'] >= 1,
      ],
      'helpful' => [
        'label' => 'Hilfsbereit',
        'description' => 'Antworten haben 10 Upvotes erhalten.',
        'earned' => static fn (array $s, int $rep): bool => $s['up'] >= 10,
      ],
      'respected' => [
        'label' => 'Angesehen',
        'description' => 'Reputation von mindestens 100.',
        'earned' => static fn (array $s, int $rep): bool => $rep >= 100,
      ],
      'expert' => [
        'label' => 'Experte',
        'description' => '10 akzeptierte Antworten.',
        'earned' => static fn (array $s, int $rep): bool => $s['accepted'] >= 10,
      ],
    ];
  }

  /**
   * Liefert die verdienten Badges.
   *
   * @param array{up:int,down:int,accepted:int,answers:int} $stats
   *
   * @return list<array{id:string,label:string,description:string}>
   */
  public function earned(array $stats, int $reputation): array {
    $badges = [];
    foreach ($this->definitions() as $id => $def) {
      if (($def['earned'])($stats, $reputation)) {
        $badges[] = ['id' => $id, 'label' => $def['label'], 'description' => $def['description']];
      }
    }
    return $badges;
  }

}
