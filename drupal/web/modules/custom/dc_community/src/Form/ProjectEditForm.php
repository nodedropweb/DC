<?php

declare(strict_types=1);

namespace Drupal\dc_community\Form;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\dc_community\Drupalorg\Projects;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Die Moderation bearbeitet oder entfernt ein angegebenes Projekt.
 */
final class ProjectEditForm extends FormBase {

  public function __construct(private readonly Projects $projects, private readonly EntityTypeManagerInterface $entityTypeManager) {}

  public static function create(ContainerInterface $container): self {
    return new self($container->get('dc_community.projects'), $container->get('entity_type.manager'));
  }

  public function getFormId(): string {
    return 'dc_community_project_edit';
  }

  /**
   * @param array<string,mixed> $form
   *
   * @return array<string,mixed>
   */
  public function buildForm(array $form, FormStateInterface $form_state, int $project = 0): array {
    $row = $this->projects->find($project);
    if (!$row) {
      throw new NotFoundHttpException();
    }
    $form_state->set('id', (int) $row['id']);
    $owner = $this->entityTypeManager->getStorage('user')->load((int) $row['uid']);
    $form['info'] = ['#markup' => '<p>' . $this->t('Mitglied: @name · Projekt: <a href=":u" rel="noopener noreferrer" target="_blank">@p</a>', [
      '@name' => $owner ? $owner->getDisplayName() : '–', ':u' => $row['url'], '@p' => $row['title'],
    ]) . '</p>'];
    if ($row['kind'] === Projects::L10N) {
      $form['kind'] = ['#type' => 'value', '#value' => Projects::L10N];
      $form['role'] = ['#type' => 'value', '#value' => $row['role']];
      $form['amount'] = [
        '#type' => 'number', '#title' => $this->t('Freigegebene Übersetzungen (laut Profil)'), '#min' => 0, '#max' => 100000000, '#default_value' => (int) $row['amount'],
        '#description' => $this->t('Bitte die Zahl am öffentlichen Profil ablesen. Ab 1 gibt es „Übersetzer“, ab 1 000 Silber, ab 10 000 Gold. Zum Erhöhen die Zahl anpassen und erneut bestätigen.'),
      ];
    }
    else {
      $form['kind'] = ['#type' => 'select', '#title' => $this->t('Art'), '#options' => Projects::KINDS, '#default_value' => $row['kind']];
      $form['role'] = ['#type' => 'select', '#title' => $this->t('Rolle'), '#options' => Projects::ROLES, '#default_value' => $row['role']];
    }
    $form['verified'] = [
      '#type' => 'checkbox', '#title' => $this->t('Von der Moderation bestätigt'), '#default_value' => (bool) $row['verified'],
      '#description' => $this->t('Mit Häkchen werden die passenden Abzeichen vergeben. Nimmt man es zurück, bleiben vergebene Abzeichen bestehen; entziehen Sie diese unter „Abzeichen verleihen“.'),
    ];
    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = ['#type' => 'submit', '#value' => $this->t('Speichern'), '#button_type' => 'primary'];
    $form['actions']['delete'] = ['#type' => 'submit', '#value' => $this->t('Projekt entfernen'), '#submit' => ['::delete']];
    $form['actions']['back'] = ['#type' => 'link', '#title' => $this->t('Zur Liste'), '#url' => Url::fromRoute('dc_community.projects_review')];
    return $form;
  }

  /**
   * @param array<string,mixed> $form
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->projects->changeByModerator((int) $form_state->get('id'), (string) $form_state->getValue('kind'), (string) $form_state->getValue('role'), (bool) $form_state->getValue('verified'), (int) $form_state->getValue('amount', 0));
    $this->messenger()->addStatus($this->t('Das Projekt wurde gespeichert.'));
    $form_state->setRedirect('dc_community.projects_review');
  }

  /**
   * @param array<string,mixed> $form
   */
  public function delete(array &$form, FormStateInterface $form_state): void {
    $this->projects->removeById((int) $form_state->get('id'));
    $this->messenger()->addStatus($this->t('Das Projekt wurde entfernt.'));
    $form_state->setRedirect('dc_community.projects_review');
  }

}
