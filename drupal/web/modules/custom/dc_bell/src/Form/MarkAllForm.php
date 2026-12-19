<?php

declare(strict_types=1);

namespace Drupal\dc_bell\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\dc_bell\Bell;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Schaltfläche „Alle als gelesen markieren“ (mit Formular-Token gegen fremde Aufrufe).
 */
final class MarkAllForm extends FormBase {

  public function __construct(private readonly Bell $bell) {}

  public static function create(ContainerInterface $container): self {
    return new self($container->get('dc_bell.bell'));
  }

  public function getFormId(): string {
    return 'dc_bell_mark_all';
  }

  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form['actions'] = ['#type' => 'actions', 'submit' => ['#type' => 'submit', '#value' => $this->t('Alle als gelesen markieren')]];
    return $form;
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $count = $this->bell->markAllSeen($this->currentUser());
    $this->messenger()->addStatus($this->formatPlural($count, 'Eine Benachrichtigung als gelesen markiert.', '@count Benachrichtigungen als gelesen markiert.'));
    $form_state->setRedirectUrl(Url::fromRoute('dc_bell.all'));
  }

}
