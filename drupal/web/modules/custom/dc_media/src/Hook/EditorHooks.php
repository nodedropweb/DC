<?php

declare(strict_types=1);

namespace Drupal\dc_media\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\dc_media\ForumUploadPolicy;

/**
 * Blendet den Knopf „Bild vom Computer hochladen“ aus, wenn das Mitglied nicht hochladen darf (ADR-0082).
 *
 * Die Sperre selbst liegt auf der Upload-Adresse (ForumUploadAccessCheck); dies spart nur den Knopf und die Fehlermeldung.
 */
final class EditorHooks {

  public function __construct(
    private readonly ForumUploadPolicy $policy,
    private readonly AccountProxyInterface $currentUser,
  ) {}

  /**
   * @param array<string, mixed> $settings
   */
  #[Hook('editor_js_settings_alter')]
  public function alterSettings(array &$settings): void {
    if ($this->policy->allowed($this->currentUser)) {
      return;
    }
    foreach (ForumUploadPolicy::EDITORS as $format) {
      if (!isset($settings['editor']['formats'][$format]['editorSettings'])) {
        continue;
      }
      $editor = &$settings['editor']['formats'][$format]['editorSettings'];
      if (isset($editor['toolbar']['items'])) {
        $editor['toolbar']['items'] = array_values(array_diff($editor['toolbar']['items'], ['drupalInsertImage']));
      }
      unset($editor['config']['drupalImageUpload']);
    }
  }

  /**
   * Sagt Neulingen unter dem Textfeld, warum es keinen Knopf zum Hochladen gibt und was sie stattdessen tun können.
   *
   * @param array<string, mixed> $form
   */
  #[Hook('form_node_question_form_alter')]
  public function questionForm(array &$form): void {
    $this->addUploadHint($form, 'field_question_body');
  }

  /**
   * @param array<string, mixed> $form
   */
  #[Hook('form_comment_answer_form_alter')]
  public function answerForm(array &$form): void {
    $this->addUploadHint($form, 'comment_body');
  }

  /**
   * @param array<string, mixed> $form
   */
  private function addUploadHint(array &$form, string $field): void {
    if ($this->policy->allowed($this->currentUser) || !isset($form[$field]['widget'][0])) {
      return;
    }
    $form[$field]['widget'][0]['#description'] = new TranslatableMarkup(
      'Bilder von deinem Computer kannst du hochladen, sobald du das Abzeichen „Mitglied“ hast. Du bekommst es mit 50 Punkten Reputation für Fragen, Antworten und Bewertungen. Bis dahin: Lege das Bild bei einem Bilddienst ab und füge die Adresse mit „Bild per Link“ ein. Es wird erst nach deiner Einwilligung geladen. Entferne vorher Passwörter und persönliche Daten aus Bildschirmfotos.'
    );
  }

}
