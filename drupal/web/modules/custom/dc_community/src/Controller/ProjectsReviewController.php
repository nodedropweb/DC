<?php

declare(strict_types=1);

namespace Drupal\dc_community\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\dc_community\Form\ProjectFilterForm;
use Drupal\dc_community\Form\ProjectReviewForm;

/**
 * Projektliste der Moderation mit Filter.
 */
final class ProjectsReviewController extends ControllerBase {

  /**
   * @return array<string,mixed>
   */
  public function page(): array {
    return [
      'filter' => $this->formBuilder()->getForm(ProjectFilterForm::class),
      'review' => $this->formBuilder()->getForm(ProjectReviewForm::class),
      '#cache' => ['contexts' => ['url.query_args']],
    ];
  }

}
