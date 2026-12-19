<?php

declare(strict_types=1);

namespace Drupal\dc_tenders\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\dc_tenders\Tenders;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Seite /ausschreibungen: offene Ausschreibungen für Drupal-Projekte.
 */
final class TendersController extends ControllerBase {

  private const PER_PAGE = 20;

  public function __construct(private readonly Tenders $tenders, private readonly RequestStack $requestStack) {}

  public static function create(ContainerInterface $container): static {
    return new static($container->get('dc_tenders.tenders'), $container->get('request_stack'));
  }

  /**
   * @return array<string,mixed>
   */
  public function page(): array {
    $request = $this->requestStack->getCurrentRequest();
    $page = max(0, (int) ($request?->query->get('page', 0) ?? 0));
    $total = $this->tenders->count();
    $rows = $this->tenders->open(self::PER_PAGE, $page);

    $build = [
      '#cache' => ['tags' => ['node_list:tender'], 'contexts' => ['url.query_args:page', 'user.permissions']],
      'intro' => ['#markup' => '<p>' . $this->t('Hier suchen Interessierte Entwicklerinnen und Entwickler für ihre Drupal-Projekte, zum Beispiel für die Migration auf Drupal 12 oder neuer. Wer ein Projekt hat, schreibt es aus. Wer helfen kann, meldet sich über die Kontaktangaben der Ausschreibung (nur für angemeldete Mitglieder sichtbar).') . '</p>'],
    ];
    if ($this->currentUser()->hasPermission('create tender content')) {
      $build['create'] = ['#type' => 'link', '#title' => $this->t('Ausschreibung einstellen'), '#url' => Url::fromRoute('node.add', ['node_type' => 'tender']), '#attributes' => ['class' => ['button']]];
    }
    else {
      $build['create'] = ['#type' => 'link', '#title' => $this->t('Anmelden und Ausschreibung einstellen'), '#url' => Url::fromRoute('user.login', [], ['query' => ['destination' => '/node/add/tender']]), '#attributes' => ['class' => ['button']]];
    }
    $build['items'] = ['#type' => 'container', '#attributes' => ['class' => ['tenders__items']]];
    foreach ($rows as $i => $row) {
      $build['items'][$i] = ['#type' => 'component', '#component' => 'dc_theme:tender-card', '#props' => $row];
    }
    if (!$rows) {
      $build['empty'] = ['#markup' => '<p>' . $this->t('Gerade gibt es keine offene Ausschreibung.') . '</p>'];
    }
    $links = [];
    if ($page > 0) {
      $links[] = '<a href="' . Url::fromRoute('dc_tenders.list', [], ['query' => $page > 1 ? ['page' => $page - 1] : []])->toString() . '">' . $this->t('Neuere') . '</a>';
    }
    if (($page + 1) * self::PER_PAGE < $total) {
      $links[] = '<a href="' . Url::fromRoute('dc_tenders.list', [], ['query' => ['page' => $page + 1]])->toString() . '">' . $this->t('Ältere') . '</a>';
    }
    if ($links) {
      $build['pager'] = ['#markup' => '<nav class="tenders__pager" aria-label="' . $this->t('Seiten der Ausschreibungen') . '">' . implode(' · ', $links) . '</nav>'];
    }
    return $build;
  }

}
