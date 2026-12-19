<?php

declare(strict_types=1);

namespace Drupal\dc_community\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\dc_community\Drupalorg\Projects;

/**
 * Filter für die Projektliste der Moderation (GET, ohne Speichern).
 */
final class ProjectFilterForm extends FormBase {

  public function getFormId(): string {
    return 'dc_community_project_filter';
  }

  /**
   * @param array<string,mixed> $form
   *
   * @return array<string,mixed>
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $query = $this->getRequest()->query;
    $form['#method'] = 'get';
    $form['#token'] = FALSE;
    $form['#attributes']['class'][] = 'projects-filter';
    $form['#after_build'][] = [self::class, 'afterBuild'];
    $form['status'] = ['#type' => 'select', '#title' => $this->t('Stand'), '#default_value' => (string) $query->get('status', 'alle'),
      '#options' => ['alle' => $this->t('Alle'), 'offen' => $this->t('Wartet auf Bestätigung'), 'bestaetigt' => $this->t('Bestätigt')]];
    $form['kind'] = ['#type' => 'select', '#title' => $this->t('Art'), '#default_value' => (string) $query->get('kind', ''), '#options' => ['' => $this->t('Alle')] + Projects::allKinds()];
    $form['role'] = ['#type' => 'select', '#title' => $this->t('Rolle'), '#default_value' => (string) $query->get('role', ''), '#options' => ['' => $this->t('Alle')] + Projects::ROLES];
    $form['q'] = ['#type' => 'search', '#title' => $this->t('Mitglied oder Projekt'), '#default_value' => (string) $query->get('q', ''), '#size' => 25];
    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = ['#type' => 'submit', '#value' => $this->t('Filtern'), '#name' => ''];
    $form['actions']['reset'] = ['#type' => 'link', '#title' => $this->t('Zurücksetzen'), '#url' => Url::fromRoute('dc_community.projects_review')];
    return $form;
  }

  /**
   * Entfernt die Formular-Kennungen, damit die Adresse sauber bleibt.
   *
   * @param array<string,mixed> $form
   *
   * @return array<string,mixed>
   */
  public static function afterBuild(array $form): array {
    unset($form['form_token'], $form['form_build_id'], $form['form_id']);
    return $form;
  }

  /**
   * @param array<string,mixed> $form
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
  }

}
