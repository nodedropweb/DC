<?php

declare(strict_types=1);

namespace Drupal\dc_community\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\dc_community\Badge\BadgeEngine;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Die Moderation verleiht oder entzieht ein Abzeichen (zum Beispiel „Modulautor“).
 */
final class BadgeGrantForm extends FormBase {

  public function __construct(private readonly BadgeEngine $engine) {}

  public static function create(ContainerInterface $container): self {
    return new self($container->get('dc_community.badges'));
  }

  public function getFormId(): string {
    return 'dc_community_badge_grant';
  }

  /**
   * @param array<string,mixed> $form
   *
   * @return array<string,mixed>
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $options = [];
    foreach ($this->engine->definitions() as $id => $def) {
      if ($def['enabled']) {
        $options[(string) $def['group_label']][$id] = $def['label'] . ' (' . $def['type_name'] . ')';
      }
    }
    $form['user'] = ['#type' => 'entity_autocomplete', '#target_type' => 'user', '#title' => $this->t('Mitglied'), '#required' => TRUE];
    $form['badge'] = ['#type' => 'select', '#title' => $this->t('Abzeichen'), '#options' => $options, '#required' => TRUE];
    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['grant'] = ['#type' => 'submit', '#value' => $this->t('Verleihen'), '#button_type' => 'primary', '#submit' => ['::grant']];
    $form['actions']['revoke'] = ['#type' => 'submit', '#value' => $this->t('Entziehen'), '#submit' => ['::revoke']];
    return $form;
  }

  /**
   * @param array<string,mixed> $form
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
  }

  /**
   * @param array<string,mixed> $form
   */
  public function grant(array &$form, FormStateInterface $form_state): void {
    $ok = $this->engine->award((int) $form_state->getValue('user'), (string) $form_state->getValue('badge'), TRUE);
    $ok ? $this->messenger()->addStatus($this->t('Das Abzeichen wurde verliehen.')) : $this->messenger()->addWarning($this->t('Das Mitglied hat dieses Abzeichen schon.'));
  }

  /**
   * @param array<string,mixed> $form
   */
  public function revoke(array &$form, FormStateInterface $form_state): void {
    $ok = $this->engine->revoke((int) $form_state->getValue('user'), (string) $form_state->getValue('badge'));
    $ok ? $this->messenger()->addStatus($this->t('Das Abzeichen wurde entzogen.')) : $this->messenger()->addWarning($this->t('Das Mitglied hat dieses Abzeichen nicht.'));
  }

}
