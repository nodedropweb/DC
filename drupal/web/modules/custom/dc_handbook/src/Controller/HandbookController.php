<?php

declare(strict_types=1);

namespace Drupal\dc_handbook\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\dc_handbook\Guides;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Seite /handbuch: Tipps und Tricks der Mitglieder.
 */
final class HandbookController extends ControllerBase {

  private const PER_PAGE = 20;

  public function __construct(private readonly Guides $guides, private readonly RequestStack $requestStack) {}

  public static function create(ContainerInterface $container): static {
    return new static($container->get('dc_handbook.guides'), $container->get('request_stack'));
  }

  /**
   * @return array<string,mixed>
   */
  public function page(): array {
    $request = $this->requestStack->getCurrentRequest();
    $page = max(0, (int) ($request?->query->get('page', 0) ?? 0));
    $topics = $this->guides->topics();
    $topic = (string) ($request?->query->get('thema', '') ?? '');
    $topic = isset($topics[$topic]) ? $topic : '';
    $total = $this->guides->count($topic);

    $build = ['#cache' => ['tags' => ['node_list:guide'], 'contexts' => ['url.query_args:page', 'url.query_args:thema', 'user.permissions'], 'max-age' => 900]];
    $build['intro'] = ['#markup' => '<p>' . $this->t('Tipps, Anleitungen und Tricks rund um Drupal, geschrieben von Mitgliedern. Neue Beiträge prüft die Moderation vor der Veröffentlichung. Videos und Bilder werden nur verlinkt und erst nach einem Klick geladen.') . '</p>'];
    $chip = static fn (string $title, array $query, bool $active) => [
      '#type' => 'link', '#title' => $title, '#url' => Url::fromRoute('dc_handbook.list', [], ['query' => $query]),
      '#attributes' => ['class' => array_merge(['events__tab'], $active ? ['is-active'] : []), 'aria-current' => $active ? 'page' : NULL],
    ];
    $build['topics'] = ['#type' => 'container', '#attributes' => ['class' => ['events__tabs', 'guides__topics']], 'all' => $chip((string) $this->t('Alle'), [], $topic === '')];
    foreach ($topics as $key => $label) {
      $build['topics'][$key] = $chip($label, ['thema' => $key], $topic === $key);
    }
    if ($this->currentUser()->hasPermission('create guide content')) {
      $build['create'] = ['#type' => 'link', '#title' => $this->t('Beitrag einreichen'), '#url' => Url::fromRoute('node.add', ['node_type' => 'guide']), '#attributes' => ['class' => ['button']]];
    }
    elseif ($this->currentUser()->isAnonymous()) {
      $build['create'] = ['#type' => 'link', '#title' => $this->t('Anmelden und Beitrag einreichen'), '#url' => Url::fromRoute('user.login', [], ['query' => ['destination' => '/node/add/guide']]), '#attributes' => ['class' => ['button']]];
    }
    $build['items'] = ['#type' => 'container', '#attributes' => ['class' => ['guides__items']]];
    foreach ($this->guides->list($topic, self::PER_PAGE, $page) as $i => $row) {
      $build['items'][$i] = ['#type' => 'component', '#component' => 'dc_theme:guide-card', '#props' => $row];
    }
    if ($total === 0) {
      $build['empty'] = ['#markup' => '<p>' . $this->t('Hier gibt es noch keinen Beitrag. Schreiben Sie den ersten.') . '</p>'];
    }
    $q = $topic !== '' ? ['thema' => $topic] : [];
    $links = [];
    if ($page > 0) {
      $links[] = '<a href="' . Url::fromRoute('dc_handbook.list', [], ['query' => $q + ($page > 1 ? ['page' => $page - 1] : [])])->toString() . '">' . $this->t('Zurück') . '</a>';
    }
    if (($page + 1) * self::PER_PAGE < $total) {
      $links[] = '<a href="' . Url::fromRoute('dc_handbook.list', [], ['query' => $q + ['page' => $page + 1]])->toString() . '">' . $this->t('Weiter') . '</a>';
    }
    if ($links) {
      $build['pager'] = ['#markup' => '<nav class="events__pager" aria-label="' . $this->t('Seiten des Handbuchs') . '">' . implode(' · ', $links) . '</nav>'];
    }
    return $build;
  }

}
