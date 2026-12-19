<?php

declare(strict_types=1);

namespace Drupal\dc_handbook\Form;

use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\dc_handbook\GuideMedia;
use Drupal\dc_handbook\Guides;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Die Moderation veröffentlicht oder lehnt neue Handbuch-Beiträge ab.
 */
final class GuideReviewForm extends FormBase {

  public function __construct(private readonly Guides $guides, private readonly DateFormatterInterface $dates) {}

  public static function create(ContainerInterface $container): self {
    return new self($container->get('dc_handbook.guides'), $container->get('date.formatter'));
  }

  public function getFormId(): string {
    return 'dc_handbook_review';
  }

  /**
   * @param array<string,mixed> $form
   *
   * @return array<string,mixed>
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $topics = $this->guides->topics();
    $options = [];
    foreach ($this->guides->pending() as $node) {
      $media = 0;
      foreach ($node->get('field_guide_media') as $item) {
        $media += GuideMedia::parse((string) $item->uri) ? 1 : 0;
      }
      $options[$node->id()] = [
        'title' => ['data' => ['#type' => 'link', '#title' => $node->label(), '#url' => $node->toUrl()]],
        'author' => $node->getOwner() ? $node->getOwner()->getDisplayName() : '–',
        'topic' => $topics[(string) $node->get('field_guide_topic')->value] ?? '',
        'media' => $media,
        'changed' => $this->dates->format((int) $node->getChangedTime(), 'custom', 'd.m.Y H:i'),
        'edit' => ['data' => ['#type' => 'link', '#title' => $this->t('Bearbeiten'), '#url' => Url::fromRoute('entity.node.edit_form', ['node' => $node->id()])]],
      ];
    }
    $form['intro'] = ['#markup' => '<p>' . $this->t('Lesen Sie den Beitrag (Link in der ersten Spalte) und prüfen Sie die verlinkten Videos und Bilder. Veröffentlichte Beiträge erscheinen im Handbuch; abgelehnte werden gelöscht.') . '</p>'];
    $form['items'] = [
      '#type' => 'tableselect', '#options' => $options, '#empty' => $this->t('Es wartet nichts auf Prüfung.'),
      '#header' => ['title' => $this->t('Beitrag'), 'author' => $this->t('Autor'), 'topic' => $this->t('Thema'), 'media' => $this->t('Medien'), 'changed' => $this->t('Geändert'), 'edit' => ''],
    ];
    if ($options) {
      $form['actions'] = ['#type' => 'actions'];
      $form['actions']['publish'] = ['#type' => 'submit', '#value' => $this->t('Veröffentlichen'), '#button_type' => 'primary', '#submit' => ['::publish']];
      $form['actions']['reject'] = ['#type' => 'submit', '#value' => $this->t('Ablehnen und löschen'), '#submit' => ['::reject']];
    }
    return $form;
  }

  /**
   * @param array<string,mixed> $form
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
  }

  /**
   * @param array<string,mixed> $form
   */
  public function publish(array &$form, FormStateInterface $form_state): void {
    $n = 0;
    foreach (array_filter((array) $form_state->getValue('items')) as $id) {
      $n += $this->guides->publish((int) $id) ? 1 : 0;
    }
    $this->messenger()->addStatus($this->formatPlural($n, '1 Beitrag veröffentlicht.', '@count Beiträge veröffentlicht.'));
  }

  /**
   * @param array<string,mixed> $form
   */
  public function reject(array &$form, FormStateInterface $form_state): void {
    $n = 0;
    foreach (array_filter((array) $form_state->getValue('items')) as $id) {
      $n += $this->guides->reject((int) $id) ? 1 : 0;
    }
    $this->messenger()->addStatus($this->formatPlural($n, '1 Beitrag gelöscht.', '@count Beiträge gelöscht.'));
  }

}
