<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_forum\Unit;

use Drupal\Core\Form\FormState;
use Drupal\dc_forum\Hook\QuestionGuideHooks;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Neue Fragen bekommen die Gliederung; unausgefüllt lassen sie sich nicht speichern.
 */
#[Group('dc_forum')]
final class QuestionGuideTest extends UnitTestCase {

  public function testPrefillAndValidation(): void {
    $form = ['field_question_body' => ['widget' => [0 => ['#default_value' => NULL]]]];
    (new QuestionGuideHooks())->formAlter($form, new FormState());
    $skeleton = $form['field_question_body']['widget'][0]['#default_value'];
    $this->assertStringContainsString('Was willst du erreichen?', $skeleton);
    $this->assertArrayHasKey('dc_guide', $form);

    // Der Editor formatiert um, am Text ändert sich nichts.
    $this->assertNotEmpty($this->errors(str_replace(["\n", '&nbsp;'], ['', "\u{00A0}"], $skeleton)));
    $this->assertEmpty($this->errors(str_replace('<li>PHP-Version:</li>', '<li>PHP-Version: 8.5</li>', $skeleton)));
  }

  /**
   * @return array<string,mixed>
   */
  private function errors(string $body): array {
    $form = [];
    $state = (new FormState())->setValue('field_question_body', [['value' => $body]]);
    QuestionGuideHooks::validate($form, $state);
    $errors = $state->getErrors();
    $state->clearErrors();
    return $errors;
  }

}
