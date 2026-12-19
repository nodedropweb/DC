<?php

declare(strict_types=1);

namespace Drupal\dc_community\Form;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Pager\PagerManagerInterface;
use Drupal\Core\Url;
use Drupal\dc_community\Badge\BadgeBulk;
use Drupal\dc_community\Badge\BadgeEngine;
use Drupal\user\Entity\Role;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Die Moderation verleiht oder entzieht Abzeichen an viele Mitglieder auf einmal (ADR-0061).
 *
 * Oben suchen und filtern (Name, Rolle, „hat“/„hat nicht“ ein Abzeichen), in der Liste ankreuzen,
 * unten Abzeichen und Aktion wählen. Entziehen und große Vorgänge fragen noch einmal nach.
 */
final class BadgeGrantForm extends FormBase {

  private const LIMIT = 50;

  /** Ab so vielen Mitgliedern fragt auch „Verleihen“ nach. */
  private const CONFIRM_FROM = 10;

  public function __construct(
    private readonly BadgeEngine $engine,
    private readonly BadgeBulk $bulk,
    private readonly PagerManagerInterface $pagerManager,
    RequestStack $requestStack,
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {
    $this->requestStack = $requestStack;
  }

  public static function create(ContainerInterface $container): self {
    return new self($container->get('dc_community.badges'), $container->get('dc_community.badge_bulk'), $container->get('pager.manager'), $container->get('request_stack'), $container->get('entity_type.manager'));
  }

  public function getFormId(): string {
    return 'dc_community_badge_grant';
  }

  /**
   * Filter aus der Adresse, nur gültige Werte.
   *
   * @return array{q:string,role:string,badge:string,has:string,status:string}
   */
  private function filters(): array {
    $query = $this->getRequest()->query->all();
    $str = static fn (string $k): string => is_string($query[$k] ?? NULL) ? trim($query[$k]) : '';
    $roles = $this->roleOptions();
    $badge = $str('badge');
    $has = $str('has');
    $status = $str('status');
    return [
      'q' => mb_substr($str('q'), 0, 60),
      'role' => isset($roles[$str('role')]) ? $str('role') : '',
      'badge' => isset($this->engine->definitions()[$badge]) ? $badge : '',
      'has' => in_array($has, ['0', '1'], TRUE) ? $has : '1',
      'status' => in_array($status, ['all', 'blocked'], TRUE) ? $status : 'active',
    ];
  }

  /**
   * @return array<string,string>
   */
  private function roleOptions(): array {
    $out = [];
    foreach (Role::loadMultiple() as $id => $role) {
      if ($id !== 'anonymous' && $id !== 'authenticated') {
        $out[(string) $id] = (string) $role->label();
      }
    }
    return $out;
  }

  /**
   * @return array<string,array<string,string>>
   */
  private function badgeOptions(): array {
    $options = [];
    foreach ($this->engine->definitions() as $id => $def) {
      if ($def['enabled']) {
        $options[(string) $def['group_label']][$id] = $def['label'] . ' (' . $def['type_name'] . ')';
      }
    }
    return $options;
  }

  /**
   * @param array<string,mixed> $form
   *
   * @return array<string,mixed>
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form['#attached']['library'][] = 'core/drupal.tableselect';
    $form['#attached']['library'][] = 'dc_community/badge_grant';
    if ($pending = $form_state->get('pending')) {
      return $this->confirmForm($form, $pending);
    }
    $f = $this->filters();
    $badges = $this->badgeOptions();
    $defs = $this->engine->definitions();

    $form['filter'] = ['#type' => 'details', '#title' => $this->t('Mitglieder suchen'), '#open' => TRUE, '#attributes' => ['class' => ['dc-badge-filter']]];
    $form['filter']['q'] = ['#type' => 'textfield', '#title' => $this->t('Name enthält'), '#default_value' => $f['q'], '#size' => 20, '#maxlength' => 60];
    $form['filter']['role'] = ['#type' => 'select', '#title' => $this->t('Rolle'), '#options' => $this->roleOptions(), '#empty_option' => $this->t('– egal –'), '#default_value' => $f['role']];
    $form['filter']['badge'] = ['#type' => 'select', '#title' => $this->t('Abzeichen'), '#options' => $badges, '#empty_option' => $this->t('– egal –'), '#default_value' => $f['badge']];
    $form['filter']['has'] = ['#type' => 'select', '#title' => $this->t('Mitglied …'), '#options' => ['1' => $this->t('hat dieses Abzeichen'), '0' => $this->t('hat dieses Abzeichen nicht')], '#default_value' => $f['has']];
    $form['filter']['status'] = ['#type' => 'select', '#title' => $this->t('Konten'), '#options' => ['active' => $this->t('aktive'), 'blocked' => $this->t('gesperrte'), 'all' => $this->t('alle')], '#default_value' => $f['status']];
    $form['filter']['actions'] = ['#type' => 'actions'];
    $form['filter']['actions']['search'] = ['#type' => 'submit', '#value' => $this->t('Suchen'), '#submit' => ['::search'], '#limit_validation_errors' => [['q'], ['role'], ['badge'], ['has'], ['status']]];
    $form['filter']['actions']['reset'] = ['#type' => 'link', '#title' => $this->t('Zurücksetzen'), '#url' => Url::fromRoute('dc_community.badge_grant'), '#attributes' => ['class' => ['button']]];

    $page = $this->pagerManager->findPage();
    $result = $this->bulk->members($f, $page, self::LIMIT);
    $this->pagerManager->createPager($result['total'], self::LIMIT);

    $options = [];
    $users = $this->entityTypeManager->getStorage('user')->loadMultiple(array_keys($result['rows']));
    foreach ($result['rows'] as $uid => $row) {
      $account = $users[$uid] ?? NULL;
      $labels = [];
      foreach ($row['badges'] as $id => $manual) {
        if (isset($defs[$id])) {
          $labels[] = $defs[$id]['label'] . ($manual ? ' ✎' : '');
        }
      }
      sort($labels);
      $options[$uid] = [
        'name' => ['data' => ['#type' => 'link', '#title' => $row['name'], '#url' => Url::fromRoute('entity.user.canonical', ['user' => $uid])]],
        'roles' => $account ? implode(', ', array_map(fn ($r) => $this->roleOptions()[$r] ?? $r, array_diff($account->getRoles(), ['authenticated']))) : '',
        'status' => $row['status'] ? $this->t('aktiv') : $this->t('gesperrt'),
        'count' => count($labels),
        'badges' => $labels ? implode(', ', $labels) : '–',
      ];
    }
    $form['summary'] = ['#markup' => '<p>' . $this->formatPlural($result['total'], '1 Mitglied gefunden.', '@count Mitglieder gefunden.') . ($result['total'] > self::LIMIT ? ' ' . $this->t('Angezeigt werden @n je Seite.', ['@n' => self::LIMIT]) : '') . ' ' . $this->t('✎ = von der Moderation verliehen.') . '</p>'];
    $form['members'] = [
      '#type' => 'tableselect',
      '#header' => ['name' => $this->t('Name'), 'roles' => $this->t('Rollen'), 'status' => $this->t('Konto'), 'count' => $this->t('Anzahl'), 'badges' => $this->t('Abzeichen')],
      '#options' => $options,
      '#empty' => $this->t('Keine Mitglieder gefunden.'),
    ];
    $form['pager'] = ['#type' => 'pager'];
    if ($result['total'] > count($options)) {
      $form['all_matching'] = ['#type' => 'checkbox', '#title' => $this->t('Alle @n Treffer dieser Suche auswählen (nicht nur diese Seite, höchstens @max)', ['@n' => $result['total'], '@max' => BadgeBulk::MAX])];
    }

    $form['bulk'] = ['#type' => 'details', '#title' => $this->t('Abzeichen verleihen oder entziehen'), '#open' => TRUE];
    $form['bulk']['badges'] = [
      '#type' => 'select', '#title' => $this->t('Abzeichen'), '#options' => $badges, '#multiple' => TRUE, '#size' => 12,
      '#default_value' => $f['badge'] !== '' ? [$f['badge']] : [],
      '#description' => $this->t('Mit Strg (Mac: Cmd) mehrere auswählen. Die Mitglieder bekommen beim Verleihen die Glückwunsch-Meldung in der Glocke.'),
    ];
    $form['bulk']['actions'] = ['#type' => 'actions'];
    $form['bulk']['actions']['grant'] = ['#type' => 'submit', '#value' => $this->t('Verleihen'), '#button_type' => 'primary', '#submit' => ['::queue'], '#op' => 'grant'];
    $form['bulk']['actions']['revoke'] = ['#type' => 'submit', '#value' => $this->t('Entziehen'), '#submit' => ['::queue'], '#op' => 'revoke'];
    return $form;
  }

  /**
   * @param array<string,mixed> $form
   * @param array{uids:list<int>,badges:list<string>,op:string} $pending
   *
   * @return array<string,mixed>
   */
  private function confirmForm(array $form, array $pending): array {
    $names = [];
    foreach ($pending['badges'] as $id) {
      $names[] = $this->engine->definitions()[$id]['label'] ?? $id;
    }
    $what = $pending['op'] === 'grant' ? $this->t('verleihen') : $this->t('entziehen');
    $form['confirm'] = ['#markup' => '<p>' . $this->t('Für @n ausgewählte Mitglieder: Abzeichen „@b“ @what. Fortfahren?', ['@n' => count($pending['uids']), '@b' => implode('“, „', $names), '@what' => $what]) . '</p>'];
    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['ok'] = ['#type' => 'submit', '#value' => $this->t('Ja, ausführen'), '#button_type' => 'primary', '#submit' => ['::run']];
    $form['actions']['cancel'] = ['#type' => 'submit', '#value' => $this->t('Abbrechen'), '#submit' => ['::cancel']];
    return $form;
  }

  /**
   * @param array<string,mixed> $form
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $trigger = $form_state->getTriggeringElement();
    if (!isset($trigger['#op'])) {
      return;
    }
    if (!array_filter((array) $form_state->getValue('badges'))) {
      $form_state->setErrorByName('badges', $this->t('Wähle mindestens ein Abzeichen.'));
    }
    if (!$form_state->getValue('all_matching') && !array_filter((array) $form_state->getValue('members'))) {
      $form_state->setErrorByName('members', $this->t('Kreuze mindestens ein Mitglied an.'));
    }
  }

  /**
   * @param array<string,mixed> $form
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
  }

  /**
   * @param array<string,mixed> $form
   */
  public function search(array &$form, FormStateInterface $form_state): void {
    $query = array_filter([
      'q' => trim((string) $form_state->getValue('q')),
      'role' => (string) $form_state->getValue('role'),
      'badge' => (string) $form_state->getValue('badge'),
      'has' => (string) $form_state->getValue('badge') !== '' ? (string) $form_state->getValue('has') : '',
      'status' => (string) $form_state->getValue('status') !== 'active' ? (string) $form_state->getValue('status') : '',
    ], static fn (string $v): bool => $v !== '');
    $form_state->setRedirect('dc_community.badge_grant', [], ['query' => $query]);
  }

  /**
   * @param array<string,mixed> $form
   */
  public function queue(array &$form, FormStateInterface $form_state): void {
    $op = (string) $form_state->getTriggeringElement()['#op'];
    $uids = $form_state->getValue('all_matching')
      ? $this->bulk->matchingUids($this->filters())
      : array_map('intval', array_keys(array_filter((array) $form_state->getValue('members'))));
    $badges = array_values(array_filter((array) $form_state->getValue('badges')));
    if ($op === 'revoke' || count($uids) >= self::CONFIRM_FROM) {
      $form_state->set('pending', ['uids' => $uids, 'badges' => $badges, 'op' => $op])->setRebuild();
      return;
    }
    $this->execute($uids, $badges, $op);
  }

  /**
   * @param array<string,mixed> $form
   */
  public function run(array &$form, FormStateInterface $form_state): void {
    $p = $form_state->get('pending');
    $this->execute($p['uids'], $p['badges'], $p['op']);
  }

  /**
   * @param array<string,mixed> $form
   */
  public function cancel(array &$form, FormStateInterface $form_state): void {
    $this->messenger()->addStatus($this->t('Abgebrochen, es wurde nichts geändert.'));
  }

  /**
   * @param list<int> $uids
   * @param list<string> $badges
   */
  private function execute(array $uids, array $badges, string $op): void {
    $r = $this->bulk->apply($uids, $badges, $op);
    $r['changed'] > 0
      ? $this->messenger()->addStatus($op === 'grant'
        ? $this->t('@c Abzeichen an @m Mitglieder verliehen (@u waren schon vorhanden oder nicht möglich).', ['@c' => $r['changed'], '@m' => $r['members'], '@u' => $r['unchanged']])
        : $this->t('@c Abzeichen bei @m Mitgliedern entzogen (@u waren nicht vorhanden).', ['@c' => $r['changed'], '@m' => $r['members'], '@u' => $r['unchanged']]))
      : $this->messenger()->addWarning($this->t('Nichts geändert: Die Abzeichen waren schon vergeben oder bei diesen Mitgliedern nicht vorhanden.'));
  }

}
