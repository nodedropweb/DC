<?php

declare(strict_types=1);

namespace Drupal\dc_community\Controller;

use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Führt zu den eigenen drupal.org-Angaben (Ziel des Menüpunkts im Konto-Menü, ADR-0051).
 */
final class DrupalOrgOwnController extends ControllerBase {

  public function go(): RedirectResponse {
    return $this->redirect('dc_community.drupalorg', ['user' => (int) $this->currentUser()->id()]);
  }

}
