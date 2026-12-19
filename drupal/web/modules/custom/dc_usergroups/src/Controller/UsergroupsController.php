<?php

declare(strict_types=1);

namespace Drupal\dc_usergroups\Controller;

use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\Core\Url;
use Drupal\image\Entity\ImageStyle;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Seite /usergroups: veröffentlichte Usergroups, nach Land und Aktivität gruppiert.
 */
final class UsergroupsController extends ControllerBase {

  /**
   * Reihenfolge und Beschriftung der Länder.
   */
  private const COUNTRIES = ['de' => 'Deutschland', 'at' => 'Österreich', 'ch' => 'Schweiz'];

  /**
   * Beschriftung der Aktivität, Reihenfolge = Sortierung (aktive zuerst).
   */
  private const STATUS = [
    'active' => 'Aktiv',
    'unverified' => 'Aktivität nicht geprüft',
    'dormant' => 'Derzeit ruhend',
  ];

  /**
   * Wörter, die in Namen nichts unterscheiden und nicht als Initialen taugen.
   */
  private const FILLER = ['drupal', 'usergroup', 'user', 'group', 'dug', 'ug', 'e', 'v', 'ev'];

  public function __construct(
    private readonly RequestStack $requestStack,
    private readonly FileUrlGeneratorInterface $fileUrlGenerator,
  ) {}

  public static function create(ContainerInterface $container): static {
    return new static($container->get('request_stack'), $container->get('file_url_generator'));
  }

  public function page(): array {
    $storage = $this->entityTypeManager()->getStorage('node');
    $ids = $storage->getQuery()->accessCheck(TRUE)
      ->condition('type', 'usergroup')->condition('status', 1)->sort('title')->execute();

    $groups = [];
    foreach ($storage->loadMultiple($ids) as $node) {
      $country = (string) $node->get('field_ug_country')->value;
      $status = (string) $node->get('field_ug_status')->value;
      if (!isset(self::COUNTRIES[$country])) {
        $country = 'de';
      }
      if (!isset(self::STATUS[$status])) {
        $status = 'unverified';
      }
      $groups[$country][$status][] = $node;
    }

    $view = $this->requestStack->getCurrentRequest()?->query->get('ansicht') === 'liste' ? 'liste' : 'raster';
    $switch = [];
    foreach (['raster' => $this->t('Raster'), 'liste' => $this->t('Liste')] as $key => $label) {
      $switch[] = [
        'label' => (string) $label,
        'url' => Url::fromRoute('dc_usergroups.page', [], $key === 'raster' ? [] : ['query' => ['ansicht' => $key]])->toString(),
        'active' => $key === $view,
      ];
    }

    $build = [
      '#cache' => ['tags' => ['node_list:usergroup', 'config:image.style.usergroup_logo'], 'contexts' => ['url.query_args:ansicht']],
      'intro' => [
        '#type' => 'container',
        '#attributes' => ['class' => ['usergroups__intro']],
        'lead' => ['#markup' => '<p>' . $this->t('Der beste Weg, Drupal besser kennenzulernen und Spaß daran zu haben, sind lokale und Online-Gruppen und Treffen vor Ort. Drupal-Profis, Mitwirkende und Interessierte kommen dort zusammen, tauschen Ideen aus, lernen voneinander und investieren Zeit, um die Drupal-Gemeinschaft, die Dokumentation und die Software zu verbessern.') . '</p>'],
        'list' => ['#markup' => '<ul><li>' . $this->t('Finde eine <strong>Gruppe in deiner Nähe</strong> in der Liste unten. Sie umfasst Deutschland, Österreich und die Schweiz.') . '</li><li>'
          . $this->t('Termine in deiner Nähe findest du bei <a href="@drupical" rel="noopener noreferrer">Drupical</a>, einer Übersicht über Drupal-Veranstaltungen weltweit (externe Seite).', ['@drupical' => 'https://www.drupical.com/']) . '</li><li>'
          . $this->t('Fachgruppen, etwa zu SEO oder zu „Women in Drupal“, und Gruppen zu einzelnen Modulen findest du in der Übersicht auf drupal.org.') . '</li></ul>'],
        'note' => ['#markup' => '<p>' . $this->t('Die Liste wird von Hand gepflegt, und wir geben pro Gruppe den einen besten Weg an, sie zu erreichen. Wo die Aktivität nicht bestätigt ist, steht das dabei. Fehlt deine Gruppe oder hat sich etwas geändert? Schreib uns über die <a href="@kontakt">Kontaktseite</a> mit dem Namen der Gruppe und dem besten Weg, sie zu erreichen (Matrix-Raum, Meetup, Chat, Webseite).', ['@kontakt' => '/kontakt']) . '</p>'],
      ],
      'switch' => ['#type' => 'component', '#component' => 'dc_theme:topic-tabs', '#props' => ['tabs' => $switch, 'label' => (string) $this->t('Ansicht der Usergroups')]],
    ];
    foreach (self::COUNTRIES as $code => $label) {
      if (empty($groups[$code])) {
        continue;
      }
      $build[$code] = [
        '#type' => 'html_tag',
        '#tag' => 'section',
        '#attributes' => ['class' => ['usergroups__country']],
        'title' => ['#type' => 'html_tag', '#tag' => 'h2', '#value' => $label],
        'items' => ['#type' => 'html_tag', '#tag' => 'div', '#attributes' => ['class' => ['usergroups__items', 'usergroups__items--' . $view]]],
      ];
      foreach (self::STATUS as $status => $status_label) {
        foreach ($groups[$code][$status] ?? [] as $node) {
          $logo = $this->logo($node);
          $build[$code]['items'][$node->id()] = [
            '#type' => 'component',
            '#component' => 'dc_theme:usergroup-card',
            '#props' => [
              'name' => $node->label(),
              'logo' => $logo['url'] ?? '',
              'initials' => $this->initials((string) $node->label()),
              'hue' => abs(crc32((string) $node->label())) % 12,
              'status' => $status,
              'status_label' => $status_label,
              'links' => $this->links($node),
              'source' => (string) $node->get('field_ug_source')->value,
            ],
            '#cache' => ['tags' => array_merge($node->getCacheTags(), $logo['tags'] ?? [])],
          ];
        }
      }
    }
    if (count($build) <= 3) {
      $build['empty'] = ['#markup' => '<p>' . $this->t('Noch keine Einträge.') . '</p>'];
    }
    return $build;
  }

  /**
   * Links der Gruppe: nur http/https, Beschriftung notfalls aus dem Hostnamen.
   *
   * @return array<int, array{url: string, label: string}>
   */
  private function links($node): array {
    $links = [];
    foreach ($node->get('field_ug_links') as $item) {
      $url = (string) $item->uri;
      if (!UrlHelper::isValid($url, TRUE) || !preg_match('#^https?://#i', $url)) {
        continue;
      }
      $label = trim((string) $item->title);
      if ($label === '') {
        $label = preg_replace('/^www\./', '', (string) parse_url($url, PHP_URL_HOST));
      }
      $links[] = ['url' => $url, 'label' => $label];
    }
    return $links;
  }

  /**
   * Logo als lokale, verkleinerte Bild-URL (nie ein fremder Server).
   *
   * @return array{url: string, tags: string[]}|null
   */
  private function logo($node): ?array {
    if (!$node->hasField('field_ug_logo') || $node->get('field_ug_logo')->isEmpty()) {
      return NULL;
    }
    $file = $node->get('field_ug_logo')->entity;
    $style = ImageStyle::load('usergroup_logo');
    if (!$file || !$style) {
      return NULL;
    }
    return ['url' => $this->fileUrlGenerator->transformRelative($style->buildUrl($file->getFileUri())), 'tags' => $file->getCacheTags()];
  }

  /**
   * Anfangsbuchstaben für Karten ohne Logo ("Bodensee / Konstanz" wird BK).
   */
  private function initials(string $title): string {
    $words = array_values(array_filter(
      preg_split('/[^\p{L}\p{N}]+/u', $title) ?: [],
      static fn(string $w): bool => $w !== '' && !in_array(mb_strtolower($w), self::FILLER, TRUE),
    ));
    if (count($words) >= 2) {
      return mb_strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1));
    }
    return mb_strtoupper(mb_substr($words[0] ?? $title, 0, 2));
  }

}
