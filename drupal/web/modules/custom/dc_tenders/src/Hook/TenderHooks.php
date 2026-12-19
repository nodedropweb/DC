<?php

declare(strict_types=1);

namespace Drupal\dc_tenders\Hook;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Session\AccountInterface;

/**
 * Formular und Zugriffe der Ausschreibungen (ADR-0042).
 */
final class TenderHooks {

  /**
   * „Aktuelle Drupal-Version“ erscheint und gilt nur bei einer Migration.
   *
   * @param array<string,mixed> $form
   */
  #[Hook('form_alter')]
  public function formAlter(array &$form, FormStateInterface $form_state, string $form_id): void {
    if (!in_array($form_id, ['node_tender_form', 'node_tender_edit_form'], TRUE) || !isset($form['field_tender_from'])) {
      return;
    }
    $form['field_tender_from']['#states'] = ['visible' => [':input[name="field_tender_kind"]' => ['value' => 'migration']]];
    $form['#validate'][] = [self::class, 'validateMigrationSource'];
  }

  /**
   * Bei einer Migration muss die bisherige Version angegeben sein.
   *
   * @param array<string,mixed> $form
   */
  public static function validateMigrationSource(array &$form, FormStateInterface $form_state): void {
    $value = static function (string $name) use ($form_state): string {
      $v = $form_state->getValue($name);
      while (is_array($v)) {
        $v = $v['value'] ?? reset($v);
      }
      return (string) $v;
    };
    if ($value('field_tender_kind') === 'migration' && $value('field_tender_from') === '') {
      $form_state->setErrorByName('field_tender_from', t('Bitte geben Sie an, von welcher Drupal-Version migriert werden soll.'));
    }
  }

  /**
   * Kontaktangaben sehen nur angemeldete Mitglieder (Schutz vor Adresssammlern).
   */
  #[Hook('entity_field_access')]
  public function fieldAccess(string $operation, FieldDefinitionInterface $field_definition, AccountInterface $account, ?FieldItemListInterface $items = NULL): AccessResultInterface {
    if ($operation !== 'view' || $field_definition->getName() !== 'field_tender_contact') {
      return AccessResult::neutral();
    }
    return AccessResult::forbiddenIf(!$account->hasPermission('view tender contact'))->cachePerPermissions();
  }

}
