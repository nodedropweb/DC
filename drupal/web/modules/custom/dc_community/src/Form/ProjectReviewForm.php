<?php

declare(strict_types=1);

namespace Drupal\dc_community\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\dc_community\Drupalorg\Projects;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Die Moderation bestätigt angegebene drupal.org-Projekte.
 */
final class ProjectReviewForm extends FormBase {

  public function __construct(private readonly Projects $projects) {}

  public static function create(ContainerInterface $container): self {
    return new self($container->get('dc_community.projects'));
  }

  public function getFormId(): string {
    return 'dc_community_project_review';
  }

  /**
   * @param array<string,mixed> $form
   *
   * @return array<string,mixed>
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $options = [];
    foreach ($this->projects->queue() as $r) {
      $dname = $this->projects->username((int) $r['uid']);
      $options[$r['id']] = [
        'user' => $r['user_name'],
        'dorg' => $dname !== '' ? ['data' => ['#type' => 'link', '#title' => $dname, '#url' => \Drupal\Core\Url::fromUri(Projects::profileUrl($dname)), '#attributes' => ['rel' => 'noopener noreferrer', 'target' => '_blank']]] : '–',
        'project' => ['data' => ['#type' => 'link', '#title' => $r['title'], '#url' => \Drupal\Core\Url::fromUri($r['url']), '#attributes' => ['rel' => 'noopener noreferrer', 'target' => '_blank']]],
        'kind' => Projects::KINDS[$r['kind']] ?? '',
        'role' => Projects::ROLES[$r['role']] ?? '',
      ];
    }
    $form['intro'] = ['#markup' => '<p>' . $this->t('Prüfen Sie auf der Projektseite unter „Maintainers“, ob das Mitglied dort steht, und bestätigen Sie dann. Ein Maintainer eines Moduls oder Themes erhält dabei automatisch das passende Abzeichen.') . '</p>'];
    $form['items'] = [
      '#type' => 'tableselect', '#options' => $options, '#empty' => $this->t('Es wartet nichts auf Bestätigung.'),
      '#header' => ['user' => $this->t('Mitglied'), 'dorg' => $this->t('drupal.org'), 'project' => $this->t('Projekt'), 'kind' => $this->t('Art'), 'role' => $this->t('Rolle')],
    ];
    if ($options) {
      $form['actions'] = ['#type' => 'actions'];
      $form['actions']['verify'] = ['#type' => 'submit', '#value' => $this->t('Bestätigen'), '#button_type' => 'primary', '#submit' => ['::verify']];
      $form['actions']['reject'] = ['#type' => 'submit', '#value' => $this->t('Ablehnen und entfernen'), '#submit' => ['::reject']];
    }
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
  public function verify(array &$form, FormStateInterface $form_state): void {
    $n = 0;
    foreach (array_filter((array) $form_state->getValue('items')) as $id) {
      $n += $this->projects->verify((int) $id) ? 1 : 0;
    }
    $this->messenger()->addStatus($this->formatPlural($n, '1 Projekt bestätigt.', '@count Projekte bestätigt.'));
  }

  /**
   * @param array<string,mixed> $form
   */
  public function reject(array &$form, FormStateInterface $form_state): void {
    $n = 0;
    foreach (array_filter((array) $form_state->getValue('items')) as $id) {
      foreach ($this->projects->queue() as $r) {
        if ((int) $r['id'] === (int) $id) {
          $this->projects->remove((int) $r['uid'], (int) $id);
          $n++;
        }
      }
    }
    $this->messenger()->addStatus($this->formatPlural($n, '1 Projekt entfernt.', '@count Projekte entfernt.'));
  }

}
