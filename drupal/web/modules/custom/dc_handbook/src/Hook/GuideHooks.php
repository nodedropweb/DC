<?php

declare(strict_types=1);

namespace Drupal\dc_handbook\Hook;

use Drupal\Core\Entity\Display\EntityViewDisplayInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\dc_handbook\GuideMedia;
use Drupal\node\NodeInterface;

/**
 * Prüfung der Medienlinks, Anzeige mit Laden auf Klick und erneute Prüfung nach Änderungen (ADR-0052).
 */
final class GuideHooks {

  private const WATCHED = ['title', 'field_guide_topic', 'field_guide_summary', 'field_guide_body', 'field_guide_version', 'field_guide_media'];

  public function __construct(private readonly AccountInterface $currentUser, private readonly MessengerInterface $messenger) {}

  /**
   * @param array<string,mixed> $form
   */
  #[Hook('form_alter')]
  public function formAlter(array &$form, FormStateInterface $form_state, string $form_id): void {
    if (in_array($form_id, ['node_guide_form', 'node_guide_edit_form'], TRUE)) {
      $form['#validate'][] = [self::class, 'validateMedia'];
      // Der Beitragstext nutzt nur das Textformat „Handbuch“ (keine Bilder, keine Frames).
      if (isset($form['field_guide_body']['widget'][0])) {
        $form['field_guide_body']['widget'][0]['#allowed_formats'] = ['handbook_html'];
      }
    }
  }

  /**
   * Nur YouTube-Links und https-Links direkt auf Bilddateien.
   *
   * @param array<string,mixed> $form
   */
  public static function validateMedia(array &$form, FormStateInterface $form_state): void {
    foreach ((array) $form_state->getValue('field_guide_media') as $delta => $item) {
      if (!is_array($item) || trim((string) ($item['uri'] ?? '')) === '') {
        continue;
      }
      if (!GuideMedia::parse((string) $item['uri'])) {
        $form_state->setErrorByName('field_guide_media][' . $delta . '][uri', t('Erlaubt sind YouTube-Links und https-Links direkt auf eine Bilddatei (png, jpg, webp, gif).'));
      }
    }
  }

  /**
   * Videos und Bilder als Platzhalter; geladen wird erst nach einem Klick.
   *
   * @param array<string,mixed> $build
   */
  #[Hook('node_view')]
  public function view(array &$build, EntityInterface $entity, EntityViewDisplayInterface $display, string $view_mode): void {
    if (!$entity instanceof NodeInterface || $entity->bundle() !== 'guide' || $view_mode !== 'full') {
      return;
    }
    $items = [];
    foreach ($entity->get('field_guide_media') as $item) {
      $media = GuideMedia::parse((string) $item->uri);
      if ($media) {
        $items[] = $media + ['title' => (string) $item->title];
      }
    }
    if ($items) {
      $build['dc_media'] = ['#type' => 'component', '#component' => 'dc_theme:guide-media', '#props' => ['items' => $items], '#weight' => 50];
    }
  }

  /**
   * Ändert ein Mitglied einen veröffentlichten Beitrag, prüft ihn die Moderation erneut.
   */
  #[Hook('node_presave')]
  public function presave(EntityInterface $node): void {
    if (!$node instanceof NodeInterface || $node->bundle() !== 'guide' || $node->isNew() || !$node->isPublished()) {
      return;
    }
    $original = $node->original ?? NULL;
    if (!$original instanceof NodeInterface || !$original->isPublished() || $this->currentUser->hasPermission('review guides')) {
      return;
    }
    foreach (self::WATCHED as $name) {
      if ($node->get($name)->getValue() !== $original->get($name)->getValue()) {
        $node->setUnpublished();
        $this->messenger->addWarning(t('Ihre Änderung wird vor der Veröffentlichung von der Moderation geprüft.'));
        return;
      }
    }
  }

}
