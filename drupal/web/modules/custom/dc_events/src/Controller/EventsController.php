<?php

declare(strict_types=1);

namespace Drupal\dc_events\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\dc_events\Events;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Seite /veranstaltungen: kommende und vergangene Veranstaltungen.
 */
final class EventsController extends ControllerBase {

  private const PER_PAGE = 20;

  public function __construct(private readonly Events $events, private readonly RequestStack $requestStack) {}

  public static function create(ContainerInterface $container): static {
    return new static($container->get('dc_events.events'), $container->get('request_stack'));
  }

  /**
   * @return array<string,mixed>
   */
  public function page(): array {
    $request = $this->requestStack->getCurrentRequest();
    $page = max(0, (int) ($request?->query->get('page', 0) ?? 0));
    $upcoming = $request?->query->get('zeit') !== 'vergangen';
    $total = $this->events->count($upcoming);
    $rows = $this->events->list($upcoming, self::PER_PAGE, $page);

    $build = [
      '#cache' => ['tags' => ['node_list:event'], 'contexts' => ['url.query_args:page', 'url.query_args:zeit', 'user.permissions'], 'max-age' => 900],
      'intro' => ['#markup' => '<p>' . $this->t('Treffen der Usergroups, Konferenzen, Sprints und Schulungen rund um Drupal. Wer etwas veranstaltet, trägt es hier ein. Die Usergroups selbst stehen im <a href=":ug">Verzeichnis</a>.', [':ug' => Url::fromRoute('dc_usergroups.page')->toString()]) . '</p>'],
    ];
    $tab = static fn (string $title, array $query, bool $active) => [
      '#type' => 'link', '#title' => $title, '#url' => Url::fromRoute('dc_events.list', [], ['query' => $query]),
      '#attributes' => ['class' => array_merge(['events__tab'], $active ? ['is-active'] : []), 'aria-current' => $active ? 'page' : NULL],
    ];
    $build['tabs'] = ['#type' => 'container', '#attributes' => ['class' => ['events__tabs']],
      'upcoming' => $tab((string) $this->t('Kommende'), [], $upcoming),
      'past' => $tab((string) $this->t('Vergangene'), ['zeit' => 'vergangen'], !$upcoming),
    ];
    if ($this->currentUser()->hasPermission('create event content')) {
      $build['create'] = ['#type' => 'link', '#title' => $this->t('Veranstaltung eintragen'), '#url' => Url::fromRoute('node.add', ['node_type' => 'event']), '#attributes' => ['class' => ['button']]];
    }
    else {
      $build['create'] = ['#type' => 'link', '#title' => $this->t('Anmelden und Veranstaltung eintragen'), '#url' => Url::fromRoute('user.login', [], ['query' => ['destination' => '/node/add/event']]), '#attributes' => ['class' => ['button']]];
    }
    $build['items'] = ['#type' => 'container', '#attributes' => ['class' => ['events__items']]];
    foreach ($rows as $i => $row) {
      $build['items'][$i] = ['#type' => 'component', '#component' => 'dc_theme:event-card', '#props' => $row];
    }
    if (!$rows) {
      $build['empty'] = ['#markup' => '<p>' . ($upcoming ? $this->t('Gerade ist nichts geplant. Tragen Sie die erste Veranstaltung ein.') : $this->t('Noch keine vergangenen Veranstaltungen.')) . '</p>'];
    }
    $q = $upcoming ? [] : ['zeit' => 'vergangen'];
    $links = [];
    if ($page > 0) {
      $links[] = '<a href="' . Url::fromRoute('dc_events.list', [], ['query' => $q + ($page > 1 ? ['page' => $page - 1] : [])])->toString() . '">' . $this->t('Zurück') . '</a>';
    }
    if (($page + 1) * self::PER_PAGE < $total) {
      $links[] = '<a href="' . Url::fromRoute('dc_events.list', [], ['query' => $q + ['page' => $page + 1]])->toString() . '">' . $this->t('Weiter') . '</a>';
    }
    if ($links) {
      $build['pager'] = ['#markup' => '<nav class="events__pager" aria-label="' . $this->t('Seiten der Veranstaltungen') . '">' . implode(' · ', $links) . '</nav>'];
    }
    return $build;
  }

}
