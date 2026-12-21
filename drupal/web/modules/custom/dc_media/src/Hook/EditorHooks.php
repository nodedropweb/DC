<?php

declare(strict_types=1);

namespace Drupal\dc_media\Hook;

use Drupal\Core\Hook\Attribute\Hook;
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

}
