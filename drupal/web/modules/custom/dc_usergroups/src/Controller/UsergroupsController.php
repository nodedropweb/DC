<?php

declare(strict_types=1);

namespace Drupal\dc_usergroups\Controller;

use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\Controller\ControllerBase;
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

  public static function create(ContainerInterface $container): static {
    return new static();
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

    $build = [
      '#cache' => ['tags' => ['node_list:usergroup']],
      'intro' => [
        '#markup' => '<p>' . $this->t('Treffpunkte der Drupal-Community in Deutschland, Österreich und der Schweiz. Die Liste wird von Hand gepflegt. Wo die Aktivität nicht bestätigt ist, steht das dabei. Die offizielle Übersicht von drupal.org heißt „Find an event to attend“.') . '</p>',
      ],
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
      ];
      foreach (self::STATUS as $status => $status_label) {
        foreach ($groups[$code][$status] ?? [] as $node) {
          $build[$code][$node->id()] = [
            '#type' => 'component',
            '#component' => 'dc_theme:usergroup-card',
            '#props' => [
              'name' => $node->label(),
              'status' => $status,
              'status_label' => $status_label,
              'links' => $this->links($node),
              'source' => (string) $node->get('field_ug_source')->value,
            ],
            '#cache' => ['tags' => $node->getCacheTags()],
          ];
        }
      }
    }
    if (count($build) <= 2) {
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

}
