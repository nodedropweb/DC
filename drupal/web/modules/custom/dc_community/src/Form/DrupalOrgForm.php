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
      $form['projects'] = [
        '#type' => 'table', '#tree' => TRUE, '#caption' => $this->t('Meine Projekte'),
        '#header' => [$this->t('Projekt'), $this->t('Art'), $this->t('Rolle'), $this->t('Stand'), $this->t('Entfernen')],
      ];
      foreach ($list as $row) {
        $id = (int) $row['id'];
        $form['projects'][$id]['title'] = ['#type' => 'link', '#title' => $row['title'], '#url' => \Drupal\Core\Url::fromUri($row['url']), '#attributes' => ['rel' => 'noopener noreferrer']];
        if ($row['kind'] === Projects::L10N) {
          $form['projects'][$id]['kind'] = ['#markup' => $this->t('Übersetzung')];
          $form['projects'][$id]['role'] = ['#markup' => '–'];
        }
        else {
          $form['projects'][$id]['kind'] = ['#type' => 'select', '#title' => $this->t('Art'), '#title_display' => 'invisible', '#options' => Projects::KINDS, '#default_value' => $row['kind']];
          $form['projects'][$id]['role'] = ['#type' => 'select', '#title' => $this->t('Rolle'), '#title_display' => 'invisible', '#options' => Projects::ROLES, '#default_value' => $row['role']];
        }
        $state = $row['verified'] ? $this->t('bestätigt') : $this->t('wartet auf Bestätigung');
        $form['projects'][$id]['state'] = ['#markup' => ($row['kind'] === Projects::L10N && $row['verified'] && (int) $row['amount'] > 0) ? $this->t('bestätigt (@n Übersetzungen)', ['@n' => number_format((int) $row['amount'], 0, ',', '.')]) : $state];
        $form['projects'][$id]['remove'] = ['#type' => 'checkbox', '#title' => $this->t('Entfernen'), '#title_display' => 'invisible'];
      }
      $form['projects_note'] = ['#markup' => '<p><small>' . $this->t('Ändern Sie Art oder Rolle, muss die Moderation das Projekt erneut bestätigen. Schon vergebene Abzeichen entzieht bei Bedarf die Moderation.') . '</small></p>'];
    }
    $form['add'] = ['#type' => 'details', '#title' => $this->t('Projekt hinzufügen'), '#open' => !$list];
    $form['add']['url'] = ['#type' => 'url', '#title' => $this->t('Adresse des Projekts'), '#description' => $this->t('Zum Beispiel https://www.drupal.org/project/views; Adressen von classic.drupal.org sind ebenfalls möglich.'), '#maxlength' => 255];
    $form['add']['kind'] = ['#type' => 'select', '#title' => $this->t('Art'), '#options' => Projects::KINDS];
    $form['add']['role'] = ['#type' => 'select', '#title' => $this->t('Meine Rolle'), '#options' => Projects::ROLES];
    $form['l10n'] = ['#type' => 'details', '#title' => $this->t('Übersetzer-Profil (localize.drupal.org)'), '#open' => FALSE];
    $form['l10n']['l10n_url'] = [
      '#type' => 'url', '#title' => $this->t('Adresse Ihres Profils'), '#maxlength' => 255,
      '#description' => $this->t('Zum Beispiel https://localize.drupal.org/user/123456. Die Moderation prüft, dass das Profil Ihnen gehört, und trägt die Zahl Ihrer freigegebenen Übersetzungen ein. Daraus ergeben sich die Abzeichen Übersetzer (ab 1), Silber (ab 1 000) und Gold (ab 10 000). Es wird nichts automatisch abgerufen.'),
    ];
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
    $l10n = trim((string) $form_state->getValue('l10n_url'));
    if ($l10n !== '' && !Projects::parseLocalizeUrl($l10n)) {
      $form_state->setErrorByName('l10n_url', $this->t('Bitte eine Adresse der Form https://localize.drupal.org/user/123456 angeben.'));
    }
  }

  /**
   * @param array<string,mixed> $form
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $uid = (int) $form_state->get('uid');
    $this->projects->setUsername($uid, (string) $form_state->getValue('username'));
    foreach ((array) $form_state->getValue('projects') as $id => $values) {
      if (!empty($values['remove'])) {
        $this->projects->remove($uid, (int) $id);
      }
      elseif ($this->projects->changeByOwner($uid, (int) $id, (string) ($values['kind'] ?? ''), (string) ($values['role'] ?? ''))) {
        $this->messenger()->addStatus($this->t('Das Projekt wurde geändert und wartet erneut auf Bestätigung.'));
      }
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
    $l10n = trim((string) $form_state->getValue('l10n_url'));
    if ($l10n !== '') {
      $error = $this->projects->addTranslation($uid, $l10n);
      if ($error) {
        $this->messenger()->addError($this->t($error));
      }
      else {
        $this->messenger()->addStatus($this->t('Ihr Übersetzer-Profil wurde eingetragen und wartet auf Bestätigung durch die Moderation.'));
      }
    }
    if ($form_state->hasValue('hidden')) {
      $this->badges->setHidden($uid, array_values(array_filter((array) $form_state->getValue('hidden'))));
    }
    $this->messenger()->addStatus($this->t('Ihre Angaben wurden gespeichert.'));
  }

}
