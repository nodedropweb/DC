<?php

declare(strict_types=1);

namespace Drupal\dc_messenger\Hook;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Url;
use Drupal\node\NodeInterface;

/**
 * Telegram-Verbindung im eigenen Profil und Vormerken für Discord.
 */
final class MessengerHooks {

  #[Hook('node_insert')]
  public function nodeInsert(NodeInterface $node): void {
    if ($node->isPublished()) {
      $this->queue($node);
    }
  }

  #[Hook('node_update')]
  public function nodeUpdate(NodeInterface $node): void {
    // Nur beim Freischalten, nicht bei jeder Änderung.
    if ($node->isPublished() && $node->getOriginal() && !$node->getOriginal()->isPublished()) {
      $this->queue($node);
    }
  }

  private function queue(NodeInterface $node): void {
    if (in_array($node->bundle(), ['news', 'question'], TRUE) && \Drupal::service('dc_messenger.discord')->configured()) {
      \Drupal::queue('dc_discord')->createItem((int) $node->id());
    }
  }

  #[Hook('cron')]
  public function cron(): void {
    $bot = \Drupal::service('dc_messenger.telegram');
    if ($bot->configured()) {
      $bot->processUpdates();
    }
  }

  /**
   * @param array<string,mixed> $form
   */
  #[Hook('form_user_form_alter')]
  public function userFormAlter(array &$form, FormStateInterface $form_state): void {
    $account = $form_state->getFormObject()->getEntity();
    $bot = \Drupal::service('dc_messenger.telegram');
    if ($account->isNew() || (int) \Drupal::currentUser()->id() !== (int) $account->id() || !$bot->configured()) {
      return;
    }
    $box = [
      '#type' => 'details',
      '#title' => t('Telegram-Hinweise'),
      '#open' => TRUE,
      '#weight' => 91,
    ];
    $button = ['#type' => 'submit', '#limit_validation_errors' => []];
    if ($bot->chatId((int) $account->id()) !== '') {
      $box['state'] = ['#markup' => '<p>' . t('Telegram ist verbunden.') . '</p>'];
      $box['unlink'] = $button + ['#value' => t('Telegram trennen'), '#submit' => [[self::class, 'unlink']]];
    }
    else {
      $url = $bot->linkUrl((int) $account->id());
      if ($url === NULL) {
        return;
      }
      $box['info'] = ['#markup' => '<p>' . t('Freiwillig und standardmäßig aus. Wir senden nur den Hinweis, dass es Neues gibt, mit Link. Gespeichert wird deine Telegram-Chat-ID. Telegram ist ein Dienst eines Drittanbieters.') . '</p>'];
      $box['link'] = ['#type' => 'link', '#title' => t('1. Bot in Telegram öffnen und „Start“ drücken'), '#url' => Url::fromUri($url), '#attributes' => ['target' => '_blank', 'rel' => 'noopener noreferrer']];
      $box['check'] = $button + ['#value' => t('2. Verbindung prüfen'), '#submit' => [[self::class, 'check']]];
    }
    $form['dc_messenger'] = $box;
  }

  public static function check(array &$form, FormStateInterface $form_state): void {
    $uid = (int) $form_state->getFormObject()->getEntity()->id();
    $bot = \Drupal::service('dc_messenger.telegram');
    $bot->processUpdates();
    $bot->chatId($uid) !== ''
      ? \Drupal::messenger()->addStatus(t('Telegram ist verbunden.'))
      : \Drupal::messenger()->addWarning(t('Noch keine Nachricht angekommen. Drücke in Telegram auf „Start“ und prüfe erneut.'));
  }

  public static function unlink(array &$form, FormStateInterface $form_state): void {
    \Drupal::service('dc_messenger.telegram')->unlink((int) $form_state->getFormObject()->getEntity()->id());
    \Drupal::messenger()->addStatus(t('Telegram wurde getrennt.'));
  }

}
