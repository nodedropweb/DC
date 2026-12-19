<?php

declare(strict_types=1);

namespace Drupal\dc_community\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\dc_community\Badge\BadgeCatalog;
use Drupal\dc_community\Badge\BadgeEngine;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Verwaltung der Abzeichen: Liste mit Zahlen, Bearbeiten, Verleihen.
 */
final class BadgeAdminController extends ControllerBase {

  public function __construct(private readonly BadgeEngine $engine) {}

  public static function create(ContainerInterface $container): self {
    return new self($container->get('dc_community.badges'));
  }

  public function list(): array {
    $counts = $this->engine->counts();
    $rows = [];
    foreach ($this->engine->definitions() as $id => $def) {
      $rows[] = [
        ['data' => ['#theme' => 'image', '#uri' => $def['image'], '#width' => 40, '#height' => 40, '#alt' => '']],
        $def['label'],
        $def['type_name'],
        $def['group_label'],
        BadgeCatalog::KIND_NAMES[$def['kind']],
        $counts[$id] ?? 0,
        $def['enabled'] ? $this->t('ja') : $this->t('nein'),
        ['data' => ['#type' => 'link', '#title' => $this->t('Bearbeiten'), '#url' => Url::fromRoute('dc_community.badge_edit', ['badge' => $id])]],
      ];
    }
    return [
      'intro' => ['#markup' => '<p>' . $this->t('Hier legen Sie fest, welche Abzeichen aktiv sind, wie sie heißen und welches Bild sie tragen. Die Rahmen (Gold, Silber, Bronze) setzt das Theme, Bilder werden eingepasst. Mitglieder auszeichnen: <a href=":g">Abzeichen verleihen</a>.', [':g' => Url::fromRoute('dc_community.badge_grant')->toString()]) . '</p>'],
      'table' => ['#type' => 'table', '#header' => [$this->t('Bild'), $this->t('Name'), $this->t('Art'), $this->t('Gruppe'), $this->t('Vergabe'), $this->t('Vergeben'), $this->t('Aktiv'), ''], '#rows' => $rows],
      '#cache' => ['tags' => [BadgeEngine::TAG_ALL, 'config:dc_community.badges']],
    ];
  }

}
