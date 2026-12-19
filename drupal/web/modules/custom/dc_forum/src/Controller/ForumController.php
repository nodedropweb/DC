<?php

declare(strict_types=1);

namespace Drupal\dc_forum\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\dc_forum\Categories;
use Drupal\dc_forum\RelativeTime;
use Drupal\dc_forum\Stats;
use Drupal\dc_forum\Topics;
use Drupal\dc_forum\Versions;
use Drupal\taxonomy\TermInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Themenliste (Startseite) und Kategorieseiten.
 */
final class ForumController extends ControllerBase {

  public function __construct(
    private readonly Topics $topics,
    private readonly RequestStack $requestStack,
    private readonly Versions $versions,
    private readonly Stats $stats,
  ) {}

  public static function create(ContainerInterface $container): static {
    return new static($container->get('dc_forum.topics'), $container->get('request_stack'), $container->get('dc_forum.versions'), $container->get('dc_forum.stats'));
  }

  public function list(): array {
    return $this->build(NULL);
  }

  public function category(TermInterface $taxonomy_term): array {
    if ($taxonomy_term->bundle() !== 'categories' || !$taxonomy_term->isPublished()) {
      throw new NotFoundHttpException();
    }
    $build = $this->build($taxonomy_term);
    // Andere Module (dc_bell: „Kategorie folgen“) dürfen die Seite ergänzen.
    $this->moduleHandler()->alter('dc_forum_category_page', $build, $taxonomy_term);
    return $build;
  }

  /**
   * Übersicht aller Kategorien als Karten mit Bild, Beschreibung, Fragenanzahl und Unterkategorien.
   */
  public function categories(): array {
    $storage = $this->entityTypeManager()->getStorage('taxonomy_term');
    $tree = $storage->loadTree('categories', 0, NULL, FALSE);
    $tree = array_values(array_filter($tree, static fn ($r) => (int) ($r->status ?? 1) === 1));
    $terms = $storage->loadMultiple(array_map(static fn ($r) => (int) $r->tid, $tree));
    $counts = [];
    foreach (\Drupal::service('dc_forum.categories')->all() as $c) {
      $counts[$c['tid']] = $c['count'];
    }
    $children = [];
    foreach ($tree as $r) {
      if ((int) ($r->parents[0] ?? 0) > 0) {
        $children[(int) $r->parents[0]][] = (int) $r->tid;
      }
    }
    $style = \Drupal\image\Entity\ImageStyle::load('dc_category_card');
    $urls = \Drupal::service('file_url_generator');
    $build = [
      '#cache' => ['tags' => ['taxonomy_term_list:categories', 'node_list:question', 'config:image.style.dc_category_card']],
      'lead' => ['#type' => 'html_tag', '#tag' => 'p', '#attributes' => ['class' => ['dc-lead']], '#plain_text' => (string) $this->t('Hier findest du die Themen, zu denen Fragen gestellt werden. Wähle eine Kategorie oder stöbere in den Unterkategorien.')],
      'grid' => ['#type' => 'container', '#attributes' => ['class' => ['dc-card-grid']]],
    ];
    foreach ($tree as $r) {
      $tid = (int) $r->tid;
      if ((int) ($r->parents[0] ?? 0) > 0 || !isset($terms[$tid])) {
        continue;
      }
      $term = $terms[$tid];
      $image = '';
      if ($style && $term->hasField('field_category_image') && !$term->get('field_category_image')->isEmpty()) {
        $file = $term->get('field_category_image')->entity;
        if ($file) {
          $image = $urls->transformRelative($style->buildUrl($file->getFileUri()));
          $build['#cache']['tags'] = array_merge($build['#cache']['tags'], $file->getCacheTags());
        }
      }
      $subs = [];
      foreach ($children[$tid] ?? [] as $child) {
        if (isset($terms[$child])) {
          $subs[] = ['label' => (string) $terms[$child]->label(), 'url' => Url::fromRoute('dc_forum.category', ['taxonomy_term' => $child])->toString()];
        }
      }
      $build['grid'][$tid] = [
        '#type' => 'component', '#component' => 'dc_theme:category-card',
        '#props' => [
          'title' => (string) $term->label(),
          'url' => Url::fromRoute('dc_forum.category', ['taxonomy_term' => $tid])->toString(),
          'description' => trim((string) $term->getDescription()),
          'count' => (int) ($counts[$tid] ?? 0),
          'image' => $image,
          'color' => Categories::colorFor($tid),
          'children' => $subs,
        ],
      ];
    }
    return $build;
  }

  public function categoryTitle(TermInterface $taxonomy_term): string {
    return (string) $taxonomy_term->label();
  }

  private function build(?TermInterface $term): array {
    $request = $this->requestStack->getCurrentRequest();
    $filter = (string) $request->query->get('f', 'neu');
    if (!in_array($filter, Topics::FILTERS, TRUE)) {
      $filter = 'neu';
    }
    $page = max(0, (int) $request->query->get('page', 0));
    $rawVersion = $request->query->all()['v'] ?? '';
    $version = is_string($rawVersion) && $this->versions->isValid($rawVersion) ? $rawVersion : '';
    $result = $this->topics->list($filter, $term ? (int) $term->id() : NULL, $page, 20, $version !== '' ? $version : NULL);
    $route = $term ? 'dc_forum.category' : 'dc_forum.list';
    $params = $term ? ['taxonomy_term' => $term->id()] : [];
    $link = static fn (array $query): string => Url::fromRoute($route, $params, ['query' => $query + ($version !== '' ? ['v' => $version] : [])])->toString();

    $labels = ['neu' => 'Neu', 'unbeantwortet' => 'Unbeantwortet', 'geloest' => 'Gelöst', 'top' => 'Top'];
    $tabs = [];
    foreach ($labels as $key => $label) {
      $tabs[] = ['label' => $label, 'url' => $link($key === 'neu' ? [] : ['f' => $key]), 'active' => $key === $filter];
    }
    $build = [
      '#cache' => [
        'contexts' => ['url.query_args', 'user.permissions'],
        'tags' => ['node_list:question', 'comment_list', 'taxonomy_term_list:categories', 'config:field.storage.node.field_drupal_version', 'config:user.settings'],
      ],
    ];
    if ($term && trim((string) $term->getDescription()) !== '') {
      $build['description'] = ['#type' => 'html_tag', '#tag' => 'p', '#attributes' => ['class' => ['dc-category-description']], '#plain_text' => trim((string) $term->getDescription())];
    }
    if ($term === NULL) {
      // Startseite der Fragen: voller Kopfbereich, bei Filtern und weiteren Seiten die kompakte Form.
      $build['hero'] = $this->hero($filter !== 'neu' || $page > 0 || $version !== '');
    }
    elseif ($this->currentUser()->hasPermission('create question content')) {
      $build['ask'] = [
        '#type' => 'html_tag', '#tag' => 'p',
        'link' => [
          '#type' => 'link', '#title' => $this->t('Frage stellen'),
          '#url' => Url::fromRoute('node.add', ['node_type' => 'question']),
          '#attributes' => ['class' => ['dc-button']],
        ],
        '#attributes' => ['class' => ['dc-actions']],
      ];
    }
    $build['tabs'] = ['#type' => 'component', '#component' => 'dc_theme:topic-tabs', '#props' => ['tabs' => $tabs]];
    if ($this->versions->all()) {
      $versionLink = fn (string $key): string => Url::fromRoute($route, $params, ['query' => array_filter(['f' => $filter === 'neu' ? NULL : $filter, 'v' => $key])])->toString();
      $versionTabs = [['label' => (string) $this->t('Alle Versionen'), 'url' => $versionLink(''), 'active' => $version === '']];
      $offered = $this->versions->supported();
      if ($version !== '' && !isset($offered[$version])) {
        // Aus einem Verweis auf eine ältere Version bleibt der Filter sichtbar und abschaltbar.
        $offered[$version] = $this->versions->label($version);
      }
      foreach ($offered as $key => $label) {
        $versionTabs[] = ['label' => $label, 'url' => $versionLink((string) $key), 'active' => $version === (string) $key];
      }
      $build['version_tabs'] = ['#type' => 'component', '#component' => 'dc_theme:topic-tabs', '#props' => ['tabs' => $versionTabs, 'label' => (string) $this->t('Nach Drupal-Version filtern')]];
    }
    $now = \Drupal::time()->getRequestTime();
    $build['rows'] = ['#type' => 'container', '#attributes' => ['class' => ['dc-list']]];
    foreach ($result['rows'] as $row) {
      $build['rows'][$row['nid']] = [
        '#type' => 'component',
        '#component' => 'dc_theme:topic-row',
        '#props' => [
          'title' => $row['title'],
          'url' => Url::fromRoute('entity.node.canonical', ['node' => $row['nid']])->toString(),
          'category' => $row['category'],
          'category_color' => Categories::colorFor($row['tid']),
          'solved' => $row['solved'],
          'replies' => $row['replies'],
          'author' => $row['author'],
          'author_hue' => $row['uid'] % 12,
          'activity' => RelativeTime::format($row['activity'], $now),
          'tags' => $row['version'] !== '' ? [$this->versions->label($row['version'])] : [],
        ],
      ];
    }
    if (!$result['rows']) {
      $build['empty'] = ['#markup' => '<p class="dc-empty">' . $this->t('Hier ist noch nichts. Stelle die erste Frage.') . '</p>'];
    }
    $pager = [];
    if ($page > 0) {
      $pager[] = ['label' => $this->t('Neuere'), 'url' => $link(array_filter(['f' => $filter === 'neu' ? NULL : $filter, 'page' => $page > 1 ? $page - 1 : NULL]))];
    }
    if ($result['has_more']) {
      $pager[] = ['label' => $this->t('Ältere'), 'url' => $link(array_filter(['f' => $filter === 'neu' ? NULL : $filter, 'page' => $page + 1]))];
    }
    if ($pager) {
      $build['pager'] = ['#theme' => 'item_list', '#items' => array_map(
        static fn ($p) => ['#type' => 'link', '#title' => $p['label'], '#url' => Url::fromUserInput($p['url'])],
        $pager
      ), '#attributes' => ['class' => ['dc-pager']]];
    }
    return $build;
  }

  /**
   * Kopfbereich der Fragenliste (Komponente dc_theme:hero).
   */
  private function hero(bool $compact): array {
    $user = $this->currentUser();
    $actions = [];
    if ($user->hasPermission('create question content')) {
      $actions[] = ['label' => (string) $this->t('Frage stellen'), 'url' => Url::fromRoute('node.add', ['node_type' => 'question'])->toString(), 'primary' => TRUE];
    }
    elseif ($user->isAnonymous()) {
      if (in_array($this->config('user.settings')->get('register'), ['visitors', 'visitors_admin_approval'], TRUE)) {
        $actions[] = ['label' => (string) $this->t('Registrieren'), 'url' => Url::fromRoute('user.register')->toString(), 'primary' => TRUE];
      }
      $actions[] = ['label' => (string) $this->t('Anmelden'), 'url' => Url::fromRoute('user.login')->toString(), 'primary' => FALSE];
    }
    $props = [
      'title' => $compact ? (string) $this->t('Fragen') : (string) $this->t('Drupal-Fragen, auf Deutsch beantwortet'),
      'compact' => $compact,
      'actions' => $actions,
    ];
    if (!$compact) {
      $props['lead'] = (string) $this->t('Stell deine Frage, finde Lösungen und nimm die beste Antwort an. Ohne Tracking und ohne externe Dienste.');
      if ($this->moduleHandler()->moduleExists('dc_search')) {
        $props['search'] = [
          'url' => Url::fromRoute('view.dc_suche.page_1')->toString(),
          'label' => (string) $this->t('Fragen, Antworten und FAQ durchsuchen'),
          'placeholder' => (string) $this->t('Fragen, Antworten und FAQ durchsuchen'),
        ];
      }
      $s = $this->stats->summary();
      if ($s['questions'] > 0) {
        $props['stats'] = [
          ['value' => (string) $s['questions'], 'label' => (string) $this->formatPlural($s['questions'], 'Frage', 'Fragen')],
          ['value' => (string) $s['answers'], 'label' => (string) $this->formatPlural($s['answers'], 'Antwort', 'Antworten')],
          ['value' => (string) $s['solved'], 'label' => (string) $this->formatPlural($s['solved'], 'gelöst', 'gelöst')],
        ];
      }
    }
    return ['#type' => 'component', '#component' => 'dc_theme:hero', '#props' => $props];
  }

}
