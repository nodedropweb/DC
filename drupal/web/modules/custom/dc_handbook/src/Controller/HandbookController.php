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
    // Ohne Themenfilter: Inhaltsverzeichnis, darunter nur, was noch nicht eingeordnet ist.
    $book = $topic === '' ? $this->guides->book() : NULL;
    $exclude = $book['nids'] ?? [];
    $total = $this->guides->count($topic, $exclude);

    $build = ['#cache' => ['tags' => array_merge(['node_list:guide'], $book ? ['bid:' . $book['bid']] : []), 'contexts' => ['url.query_args:page', 'url.query_args:thema', 'user.permissions'], 'max-age' => 900]];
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
    if ($book) {
      $build['toc'] = $this->toc($book);
      if ($total > 0) {
        $build['more'] = ['#type' => 'html_tag', '#tag' => 'h2', '#value' => $this->t('Noch nicht eingeordnet')];
      }
    }
    $build['items'] = ['#type' => 'container', '#attributes' => ['class' => ['guides__items']]];
    foreach ($this->guides->list($topic, self::PER_PAGE, $page, $exclude) as $i => $row) {
      $build['items'][$i] = ['#type' => 'component', '#component' => 'dc_theme:guide-card', '#props' => $row];
    }
    if ($total === 0 && !$book) {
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

  /**
   * Inhaltsverzeichnis mit Einstieg und Druckansicht.
   *
   * @param array<string,mixed> $book
   *   Ergebnis von Guides::book().
   *
   * @return array<string,mixed>
   */
  private function toc(array $book): array {
    $toc = ['#type' => 'container', '#attributes' => ['class' => ['guides__book']]];
    $toc['start'] = ['#type' => 'link', '#title' => $this->t('Von vorne lesen'), '#url' => $book['root']->toUrl(), '#attributes' => ['class' => ['button', 'button--primary']]];
    if ($this->currentUser()->hasPermission('access printer-friendly version')) {
      $toc['print'] = ['#type' => 'link', '#title' => $this->t('Alles auf einer Seite (zum Drucken)'), '#url' => Url::fromRoute('book.export', ['type' => 'html', 'node' => $book['bid']]), '#attributes' => ['class' => ['guides__print']]];
    }
    $toc['title'] = ['#type' => 'html_tag', '#tag' => 'h2', '#value' => $this->t('Inhalt')];
    $toc['list'] = $this->tocList($book['entries'], 'guides__toc');
    return $toc;
  }

  /**
   * @param list<array<string,mixed>> $entries
   *
   * @return array<string,mixed>
   */
  private function tocList(array $entries, string $class): array {
    $items = [];
    foreach ($entries as $entry) {
      $item = ['link' => $entry['node']->toLink()->toRenderable()];
      if ($entry['below']) {
        $item['below'] = $this->tocList($entry['below'], 'guides__toc-pages');
      }
      $items[] = $item;
    }
    return ['#theme' => 'item_list', '#list_type' => 'ol', '#items' => $items, '#attributes' => ['class' => [$class]]];
  }

}
