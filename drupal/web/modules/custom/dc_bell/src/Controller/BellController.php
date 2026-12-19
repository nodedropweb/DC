<?php

declare(strict_types=1);

namespace Drupal\dc_bell\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Url;
use Drupal\dc_bell\Bell;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Liste aller Benachrichtigungen und Öffnen einer einzelnen (markiert sie als gelesen).
 */
final class BellController extends ControllerBase {

  public function __construct(private readonly Bell $bell, private readonly DateFormatterInterface $dates) {}

  public static function create(ContainerInterface $container): self {
    return new self($container->get('dc_bell.bell'), $container->get('date.formatter'));
  }

  public function all(): array {
    $account = $this->currentUser();
    $items = [];
    foreach ($this->bell->items($account) as $item) {
      $link = [
        '#type' => 'link', '#title' => $item['text'],
        '#url' => Url::fromRoute('dc_bell.open', ['id' => $item['id']]),
      ];
      $items[] = [
        '#wrapper_attributes' => ['class' => ['bell-list__item', $item['seen'] ? 'is-seen' : 'is-new']],
        'icon' => $item['icon'] === '' ? [] : ['#type' => 'html_tag', '#tag' => 'img', '#attributes' => ['src' => $item['icon'], 'alt' => '', 'width' => 28, 'height' => 28, 'loading' => 'lazy', 'class' => ['bell-list__icon']]],
        'link' => $link,
        'when' => ['#markup' => ' <time class="bell-list__when">' . $this->dates->format($item['created'], 'custom', 'd.m.Y H:i') . '</time>'],
      ];
    }
    $build = [
      '#cache' => ['tags' => [Bell::cacheTag((int) $account->id())], 'contexts' => ['user']],
      'intro' => ['#markup' => '<p class="bell-list__intro">' . $this->t('Hier siehst du neue Antworten auf Fragen, denen du folgst, neue Abzeichen und wenn deine Antworten angenommen oder hilfreich bewertet wurden. Gespeichert wird dazu nichts Zusätzliches; Matrix-Nachrichten (optional) stellst du in deinem Profil ein.') . '</p>'],
    ];
    if ($items) {
      $build['list'] = ['#theme' => 'item_list', '#items' => $items, '#attributes' => ['class' => ['bell-list']]];
      $build['mark'] = $this->formBuilder()->getForm('Drupal\dc_bell\Form\MarkAllForm');
    }
    else {
      $build['empty'] = ['#markup' => '<p class="bell-list__empty">' . $this->t('Keine Benachrichtigungen.') . '</p>'];
    }
    $build['subs'] = ['#type' => 'link', '#title' => $this->t('Abos verwalten'),
      '#url' => Url::fromRoute('danse.subscriptions', ['user' => $account->id()]), '#access' => $account->hasPermission('access content')];
    return $build;
  }

  public function open(int $id): RedirectResponse {
    $target = $this->bell->open($this->currentUser(), $id);
    if ($target === NULL) {
      $this->messenger()->addStatus($this->t('Diese Benachrichtigung gibt es nicht mehr.'));
      return new RedirectResponse(Url::fromRoute('dc_bell.all')->toString());
    }
    return new RedirectResponse($target);
  }

}
