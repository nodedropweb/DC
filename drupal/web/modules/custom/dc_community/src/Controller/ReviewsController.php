<?php

declare(strict_types=1);

namespace Drupal\dc_community\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\dc_community\Reviews;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Startseite für die Moderation: was wartet auf Prüfung.
 */
final class ReviewsController extends ControllerBase {

  public function __construct(private readonly Reviews $reviews) {}

  public static function create(ContainerInterface $container): self {
    return new self($container->get('dc_community.reviews'));
  }

  /**
   * @return array<string,mixed>
   */
  public function page(): array {
    $counts = $this->reviews->counts($this->currentUser());
    $items = [];
    if ($this->currentUser()->hasPermission('grant badges')) {
      $items[] = ['#type' => 'link', '#title' => $this->formatPlural($counts['projects'], 'Angegebene Projekte: 1 wartet auf Bestätigung', 'Angegebene Projekte: @count warten auf Bestätigung'), '#url' => Url::fromRoute('dc_community.projects_review')];
    }
    if ($this->currentUser()->hasPermission('review guides') && $this->moduleHandler()->moduleExists('dc_handbook')) {
      $items[] = ['#type' => 'link', '#title' => $this->formatPlural($counts['guides'], 'Handbuch: 1 neuer Beitrag wartet auf Prüfung', 'Handbuch: @count neue Beiträge warten auf Prüfung'), '#url' => Url::fromRoute('dc_handbook.review')];
    }
    return [
      'intro' => ['#markup' => '<p>' . $this->t('Hier sammelt sich, was die Moderation freigeben oder prüfen muss.') . '</p>'],
      'list' => ['#theme' => 'item_list', '#items' => $items],
      '#cache' => ['tags' => [Reviews::TAG, 'node_list:guide'], 'contexts' => ['user.permissions']],
    ];
  }

}
