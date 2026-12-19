<?php

declare(strict_types=1);

namespace Drupal\dc_bell\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Url;
use Drupal\dc_bell\Bell;
use Drupal\dc_bell\QuestionFollow;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Liste aller Benachrichtigungen und Öffnen einer einzelnen (markiert sie als gelesen).
 */
final class BellController extends ControllerBase {

  public function __construct(private readonly Bell $bell, private readonly DateFormatterInterface $dates, private readonly QuestionFollow $follow) {}

  public static function create(ContainerInterface $container): self {
    return new self($container->get('dc_bell.bell'), $container->get('date.formatter'), $container->get('dc_bell.follow'));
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
      'intro' => ['#markup' => '<p class="bell-list__intro">' . $this->t('Hier siehst du neue Antworten auf Fragen, denen du folgst, neue Fragen in gefolgten Kategorien, neue Abzeichen und wenn deine Antworten angenommen oder hilfreich bewertet wurden. Gespeichert wird dazu nichts Zusätzliches; Matrix-Nachrichten (optional) stellst du in deinem Profil ein.') . '</p>'],
    ];
    if ($items) {
      $build['list'] = ['#theme' => 'item_list', '#items' => $items, '#attributes' => ['class' => ['bell-list']]];
      $build['mark'] = $this->formBuilder()->getForm('Drupal\dc_bell\Form\MarkAllForm');
    }
    else {
      $build['empty'] = ['#markup' => '<p class="bell-list__empty">' . $this->t('Keine Benachrichtigungen.') . '</p>'];
    }
    $tids = $this->follow->followedCategories((int) $account->id());
    $links = [];
    foreach ($this->entityTypeManager()->getStorage('taxonomy_term')->loadMultiple($tids) as $term) {
      $links[] = ['#type' => 'link', '#title' => $term->label(), '#url' => Url::fromRoute('dc_forum.category', ['taxonomy_term' => $term->id()])];
    }
    $build['followed'] = [
      '#type' => 'container',
      'title' => ['#markup' => '<h2>' . $this->t('Gefolgte Kategorien') . '</h2>'],
      'list' => $links ? ['#theme' => 'item_list', '#items' => $links] : ['#markup' => '<p>' . $this->t('Du folgst noch keiner Kategorie. Auf der Seite einer Kategorie findest du „Dieser Kategorie folgen“.') . '</p>'],
      'all' => ['#markup' => '<p>' . ($this->follow->wantsAll((int) $account->id()) ? $this->t('Du bekommst alle neuen Fragen gemeldet.') : $this->t('Alle neuen Fragen melden ist aus. Du kannst das in deinem Profil einschalten.')) . '</p>'],
    ];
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
