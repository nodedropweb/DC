<?php

declare(strict_types=1);

namespace Drupal\dc_community\Form;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\dc_community\Badge\BadgeEngine;
use Drupal\dc_community\Drupalorg\Projects;
use Drupal\user\UserInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Eigene drupal.org-Angaben, Projekte und sichtbare Abzeichen (ADR-0051).
 */
final class DrupalOrgForm extends FormBase {

  public function __construct(private readonly Projects $projects, private readonly BadgeEngine $badges) {}

  public static function create(ContainerInterface $container): self {
    return new self($container->get('dc_community.projects'), $container->get('dc_community.badges'));
  }

  public function getFormId(): string {
    return 'dc_community_drupalorg';
  }

  public static function access(AccountInterface $account, UserInterface $user): AccessResult {
    return AccessResult::allowedIf($account->isAuthenticated() && ((int) $account->id() === (int) $user->id() || $account->hasPermission('administer users')))->cachePerUser();
  }

  /**
   * @param array<string,mixed> $form
   *
   * @return array<string,mixed>
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?UserInterface $user = NULL): array {
    $uid = (int) $user->id();
    $form_state->set('uid', $uid);
    $form['intro'] = ['#markup' => '<p>' . $this->t('Alle Angaben sind freiwillig und öffentlich sichtbar. Projekte zählen für Abzeichen erst, wenn die Moderation sie bestätigt hat. Dafür prüft sie Ihren Eintrag in der Maintainer-Liste des Projekts auf drupal.org.') . '</p>'];
    $form['username'] = [
      '#type' => 'textfield', '#title' => $this->t('Benutzername auf drupal.org'), '#default_value' => $this->projects->username($uid),
      '#maxlength' => 60, '#description' => $this->t('Nur der Name, ohne Adresse. Ihr Profil wird dann als https://www.drupal.org/u/… verlinkt.'),
    ];
    $list = $this->projects->list($uid);
    if ($list) {
      $options = [];
      foreach ($list as $row) {
        $options[$row['id']] = $row['title'] . ' · ' . (Projects::KINDS[$row['kind']] ?? '') . ' · ' . (Projects::ROLES[$row['role']] ?? '') . ' · ' . ($row['verified'] ? $this->t('bestätigt') : $this->t('wartet auf Bestätigung'));
      }
      $form['remove'] = ['#type' => 'checkboxes', '#title' => $this->t('Meine Projekte (zum Entfernen ankreuzen)'), '#options' => $options];
    }
    $form['add'] = ['#type' => 'details', '#title' => $this->t('Projekt hinzufügen'), '#open' => !$list];
    $form['add']['url'] = ['#type' => 'url', '#title' => $this->t('Adresse des Projekts'), '#description' => $this->t('Zum Beispiel https://www.drupal.org/project/views; Adressen von classic.drupal.org sind ebenfalls möglich.'), '#maxlength' => 255];
    $form['add']['kind'] = ['#type' => 'select', '#title' => $this->t('Art'), '#options' => Projects::KINDS];
    $form['add']['role'] = ['#type' => 'select', '#title' => $this->t('Meine Rolle'), '#options' => Projects::ROLES];
    $mine = [];
    foreach ($this->badges->forUser($uid, FALSE) as $b) {
      $mine[$b['id']] = $b['label'];
    }
    if ($mine) {
      $form['hidden'] = [
        '#type' => 'checkboxes', '#title' => $this->t('Im Profil und in der Karte ausblenden'), '#options' => $mine,
        '#default_value' => array_values(array_intersect($this->badges->hiddenFor($uid), array_keys($mine))),
        '#description' => $this->t('Ausgeblendete Abzeichen bleiben Ihnen erhalten, andere sehen sie nicht.'),
      ];
    }
    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = ['#type' => 'submit', '#value' => $this->t('Speichern'), '#button_type' => 'primary'];
    return $form;
  }

  /**
   * @param array<string,mixed> $form
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $name = trim((string) $form_state->getValue('username'));
    if ($name !== '' && !Projects::validUsername($name)) {
      $form_state->setErrorByName('username', $this->t('Der Benutzername darf nur Buchstaben, Ziffern, Leerzeichen, Punkt, Unterstrich und Bindestrich enthalten.'));
    }
    $url = trim((string) $form_state->getValue('url'));
    if ($url !== '' && !Projects::parseProjectUrl($url)) {
      $form_state->setErrorByName('url', $this->t('Bitte eine Projektadresse der Form https://www.drupal.org/project/name angeben.'));
    }
  }

  /**
   * @param array<string,mixed> $form
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $uid = (int) $form_state->get('uid');
    $this->projects->setUsername($uid, (string) $form_state->getValue('username'));
    foreach (array_filter((array) $form_state->getValue('remove')) as $id) {
      $this->projects->remove($uid, (int) $id);
    }
    $url = trim((string) $form_state->getValue('url'));
    if ($url !== '') {
      $error = $this->projects->add($uid, $url, (string) $form_state->getValue('kind'), (string) $form_state->getValue('role'));
      if ($error) {
        $this->messenger()->addError($this->t($error));
      }
      else {
        $this->messenger()->addStatus($this->t('Das Projekt wurde eingetragen und wartet auf Bestätigung durch die Moderation.'));
      }
    }
    if ($form_state->hasValue('hidden')) {
      $this->badges->setHidden($uid, array_values(array_filter((array) $form_state->getValue('hidden'))));
    }
    $this->messenger()->addStatus($this->t('Ihre Angaben wurden gespeichert.'));
  }

}
