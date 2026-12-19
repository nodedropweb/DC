<?php

declare(strict_types=1);

namespace Drupal\dc_forum\Hook;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Anleitung und Gliederung beim Stellen einer neuen Frage (ADR-0068).
 */
final class QuestionGuideHooks {

  /**
   * Nur das Formular für neue Fragen; beim Bearbeiten bleibt der Text unberührt.
   *
   * @param array<string,mixed> $form
   */
  #[Hook('form_node_question_form_alter')]
  public function formAlter(array &$form, FormStateInterface $form_state): void {
    $form['dc_guide'] = $this->guide();
    if (isset($form['field_question_body']['widget'][0]) && empty($form['field_question_body']['widget'][0]['#default_value'])) {
      $form['field_question_body']['widget'][0]['#default_value'] = self::skeleton();
      $form['field_question_body']['widget'][0]['#format'] = 'forum_html';
    }
    $form['#validate'][] = [self::class, 'validate'];
  }

  /**
   * Das Feld ist durch die Gliederung nie leer, deshalb hier prüfen.
   *
   * @param array<string,mixed> $form
   */
  public static function validate(array &$form, FormStateInterface $form_state): void {
    $body = (string) $form_state->getValue(['field_question_body', 0, 'value']);
    if (self::text($body) === self::text(self::skeleton())) {
      $form_state->setErrorByName('field_question_body][0][value', t('Bitte beschreibe dein Problem unter den Überschriften.'));
    }
  }

  private static function skeleton(): string {
    return (string) file_get_contents(dirname(__DIR__, 2) . '/data/question.html');
  }

  /**
   * Nur der sichtbare Text, ohne Markup und Leerraum, die der Editor ändert.
   */
  private static function text(string $html): string {
    return (string) preg_replace('/[\s\x{00A0}]+/u', '', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
  }

  /**
   * @return array<string,mixed>
   */
  private function guide(): array {
    return [
      '#type' => 'container',
      '#weight' => -100,
      '#attributes' => ['class' => ['question-guide']],
      'title' => ['#type' => 'html_tag', '#tag' => 'h2', '#value' => t('So kommst du am schnellsten zu einer Antwort')],
      'rules' => ['#theme' => 'item_list', '#items' => [
        t('Suche zuerst oben in der Suche. Vielleicht ist deine Frage schon beantwortet.'),
        t('Stelle nur eine Frage je Beitrag.'),
        t('Der Titel nennt das Problem, zum Beispiel „Views zeigt nach dem Update keine Bilder mehr“ statt „Hilfe!“.'),
        t('Entferne Passwörter, Zugangsschlüssel, E-Mail-Adressen und andere persönliche Daten aus Meldungen und Code.'),
      ]],
      'intro' => ['#type' => 'html_tag', '#tag' => 'p', '#value' => t('Fülle die Abschnitte im Textfeld aus und lösche, was nicht passt:')],
      'sections' => ['#theme' => 'item_list', '#items' => [
        t('Ziel: in ein bis zwei Sätzen.'),
        t('Schritte: der Reihe nach, damit andere den Fehler nachstellen können.'),
        t('Fehlermeldungen: wörtlich kopieren, auch aus „Berichte → Neueste Protokollmeldungen“.'),
        t('Umgebung: die Drupal-Version im Feld „Drupal-Version“ wählen, den Rest im Text, zum Beispiel DDEV oder Webhosting.'),
        t('Versuche: zum Beispiel Cache geleert oder Datenbank-Updates ausgeführt, dazu Links, die du schon gelesen hast.'),
      ]],
      'after' => ['#type' => 'html_tag', '#tag' => 'p', '#value' => t('Nach dem Absenden: Beantworte Rückfragen und markiere die Antwort, die dir geholfen hat, als Lösung.')],
    ];
  }

}
