<?php

declare(strict_types=1);

namespace Drupal\dc_community\Form;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\dc_community\Badge\BadgeCatalog;
use Drupal\dc_community\Badge\BadgeEngine;
use Drupal\file\FileUsage\FileUsageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Ein Abzeichen bearbeiten: aktiv, Name, Text und eigenes Bild.
 *
 * Bilder: PNG, JPG oder WebP, höchstens 512 KB. SVG ist absichtlich nicht erlaubt
 * (kann Skripte enthalten). Das Theme setzt den Rahmen; das Bild wird rund eingepasst.
 */
final class BadgeEditForm extends FormBase {

  public function __construct(
    private readonly BadgeEngine $engine,
    private readonly ConfigFactoryInterface $badgeConfig,
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly FileUsageInterface $fileUsage,
    private readonly FileUrlGeneratorInterface $fileUrl,
  ) {}

  public static function create(ContainerInterface $container): self {
    return new self(
      $container->get('dc_community.badges'), $container->get('config.factory'), $container->get('entity_type.manager'),
      $container->get('file.usage'), $container->get('file_url_generator'),
    );
  }

  public function getFormId(): string {
    return 'dc_community_badge_edit';
  }

  /**
   * @param array<string,mixed> $form
   *
   * @return array<string,mixed>
   */
  public function buildForm(array $form, FormStateInterface $form_state, string $badge = ''): array {
    $def = $this->engine->definitions()[$badge] ?? NULL;
    if (!$def) {
      throw new NotFoundHttpException();
    }
    $form_state->set('badge', $badge);
    $form['title'] = ['#markup' => '<p><img src="' . htmlspecialchars($def['image'], ENT_QUOTES) . '" width="96" height="96" alt="" style="border-radius:50%"> ' . htmlspecialchars($def['type_name']) . ' · ' . htmlspecialchars($def['group_label']) . '</p>'];
    $form['enabled'] = ['#type' => 'checkbox', '#title' => $this->t('Aktiv'), '#default_value' => $def['enabled'], '#description' => $this->t('Inaktive Abzeichen werden nicht mehr vergeben und nicht angezeigt; bereits vergebene bleiben gespeichert.')];
    $form['label'] = ['#type' => 'textfield', '#title' => $this->t('Name'), '#default_value' => $def['label'], '#required' => TRUE, '#maxlength' => 80];
    $form['description'] = ['#type' => 'textarea', '#title' => $this->t('Beschreibung'), '#default_value' => $def['description'], '#required' => TRUE, '#rows' => 3];
    $form['image'] = [
      '#type' => 'managed_file',
      '#title' => $this->t('Eigenes Bild'),
      '#description' => $this->t('Quadratisch, mindestens 256 × 256 Pixel, PNG, JPG oder WebP, höchstens 512 KB. Ohne Bild gilt die mitgelieferte Grafik. Der Rahmen kommt vom Theme.'),
      '#upload_location' => 'public://badges',
      '#upload_validators' => ['FileExtension' => ['extensions' => 'png jpg jpeg webp'], 'FileSizeLimit' => ['fileLimit' => 524288]],
      '#default_value' => [],
    ];
    if ($def['custom_image']) {
      $form['remove_image'] = ['#type' => 'checkbox', '#title' => $this->t('Eigenes Bild entfernen und die mitgelieferte Grafik verwenden')];
    }
    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = ['#type' => 'submit', '#value' => $this->t('Speichern'), '#button_type' => 'primary'];
    $form['actions']['back'] = ['#type' => 'link', '#title' => $this->t('Zur Liste'), '#url' => Url::fromRoute('dc_community.badges_admin')];
    return $form;
  }

  /**
   * @param array<string,mixed> $form
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $badge = (string) $form_state->get('badge');
    $def = $this->engine->definitions()[$badge];
    $config = $this->badgeConfig->getEditable('dc_community.badges');
    $all = $config->get('badges') ?? [];
    $catalog = BadgeCatalog::all()[$badge];
    $label = trim((string) $form_state->getValue('label'));
    $desc = trim((string) $form_state->getValue('description'));
    $entry = [
      'enabled' => (bool) $form_state->getValue('enabled'),
      'label' => $label === $catalog['label'] ? '' : $label,
      'description' => $desc === $catalog['description'] ? '' : $desc,
      'image_uri' => $def['image_uri'],
    ];
    $index = (int) array_search($badge, array_keys(BadgeCatalog::all()), TRUE) + 1;
    $fids = (array) $form_state->getValue('image');
    $fid = (int) (reset($fids) ?: 0);
    $remove = (bool) $form_state->getValue('remove_image');
    if (($remove || $fid) && $entry['image_uri'] !== '') {
      $this->dropFile($entry['image_uri'], $index);
      $entry['image_uri'] = '';
    }
    if ($fid) {
      $file = $this->entityTypeManager->getStorage('file')->load($fid);
      if ($file) {
        $file->setPermanent();
        $file->save();
        $this->fileUsage->add($file, 'dc_community', 'badge', $index);
        $entry['image_uri'] = $file->getFileUri();
      }
    }
    $all[$badge] = $entry;
    $config->set('badges', $all)->save();
    $this->messenger()->addStatus($this->t('Das Abzeichen „@name“ wurde gespeichert.', ['@name' => $label]));
    $form_state->setRedirect('dc_community.badges_admin');
  }

  private function dropFile(string $uri, int $index): void {
    $storage = $this->entityTypeManager->getStorage('file');
    foreach ($storage->loadByProperties(['uri' => $uri]) as $file) {
      $this->fileUsage->delete($file, 'dc_community', 'badge', $index);
      if (!$this->fileUsage->listUsage($file)) {
        $file->delete();
      }
    }
  }

}
