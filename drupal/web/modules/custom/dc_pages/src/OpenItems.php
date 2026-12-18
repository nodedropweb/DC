<?php

declare(strict_types=1);

namespace Drupal\dc_pages;

use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * Was an den festen Seiten vor dem Livegang noch offen ist.
 *
 * Gemeldet werden: Pflichtseiten, die fehlen oder nicht veröffentlicht sind,
 * und Seiten, in denen noch ein Platzhalter oder der Entwurfshinweis steht.
 */
class OpenItems {

  /** Seiten, ohne die die Seite nicht öffentlich gehen darf. */
  public const REQUIRED = ['Impressum', 'Datenschutz'];

  public const MARKERS = ['PLATZHALTER' => 'Platzhalter offen', 'ENTWURF' => 'Entwurfshinweis steht noch'];

  public function __construct(private readonly EntityTypeManagerInterface $entityTypeManager) {}

  /**
   * @return list<array{title:string,reason:string}>
   */
  public function all(): array {
    $items = [];
    $byTitle = [];
    foreach ($this->entityTypeManager->getStorage('node')->loadByProperties(['type' => 'static_page']) as $node) {
      $byTitle[(string) $node->label()] = $node;
    }
    foreach (self::REQUIRED as $title) {
      if (!isset($byTitle[$title])) {
        $items[] = ['title' => $title, 'reason' => 'Pflichtseite fehlt'];
      }
    }
    ksort($byTitle);
    foreach ($byTitle as $title => $node) {
      if (!$node->isPublished()) {
        $items[] = ['title' => $title, 'reason' => in_array($title, self::REQUIRED, TRUE) ? 'Pflichtseite nicht veröffentlicht' : 'nicht veröffentlicht'];
      }
      $body = (string) $node->get('field_page_body')->value;
      foreach (self::MARKERS as $marker => $reason) {
        if (str_contains($body, $marker)) {
          $items[] = ['title' => $title, 'reason' => $reason];
        }
      }
    }
    return $items;
  }

}
