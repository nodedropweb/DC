<?php

declare(strict_types=1);

namespace Drupal\dc_news\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\dc_news\Articles;

/**
 * Alle Neuigkeiten.
 */
final class NewsController extends ControllerBase {

  public function list(): array {
    return [
      '#attached' => ['library' => ['dc_news/news']],
      '#cache' => ['tags' => ['node_list:news'], 'contexts' => ['url.query_args.pagers:0', 'user.permissions']],
      'items' => Articles::build(10, TRUE) ?: ['#markup' => '<p>' . $this->t('Noch keine Neuigkeiten.') . '</p>'],
      'pager' => ['#type' => 'pager'],
    ];
  }

}
