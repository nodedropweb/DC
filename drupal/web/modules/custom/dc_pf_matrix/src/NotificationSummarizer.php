<?php

declare(strict_types=1);

namespace Drupal\dc_pf_matrix;

use Drupal\comment\CommentInterface;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Site\Settings;
use Drupal\Core\Url;
use Drupal\node\NodeInterface;
use Drupal\user\UserInterface;
use Drupal\danse\Entity\NotificationInterface;

/**
 * Ermittelt aus der Entität einer Benachrichtigung den kurzen Nachrichtentext.
 *
 * Das Push Framework übergibt dem Kanal die Nutzlast-Entität der Danse-Benachrichtigung
 * (bei neuen Antworten: den Kommentar). Zusätzlich wird die Benachrichtigung selbst akzeptiert.
 */
class NotificationSummarizer {

  public function describe(ContentEntityInterface $entity): string {
    try {
      if ($entity instanceof NotificationInterface) {
        $entity = $entity->event()->getPayload()?->getEntity() ?? $entity;
      }
      if ($entity instanceof UserInterface) {
        // Meldungen „Abzeichen“ und „Anerkennung“ (Nutzlast-Entität ist das Konto): Link zur Liste der Meldungen.
        return NotificationText::personal($this->publicUrl(Url::fromRoute('dc_bell.all')));
      }
      if ($entity instanceof NodeInterface && $entity->bundle() === 'question') {
        return NotificationText::question((string) $entity->label(), $this->publicUrl($entity->toUrl('canonical')));
      }
      if ($entity instanceof CommentInterface && ($parent = $entity->getCommentedEntity())) {
        return NotificationText::reply((string) $parent->label(), $this->publicUrl($parent->toUrl('canonical')));
      }
    }
    catch (\Throwable) {
      // Fällt auf den allgemeinen Text zurück; nichts davon wird geloggt (Datensparsamkeit).
    }
    return NotificationText::generic($this->publicUrl(Url::fromRoute('<front>')));
  }

  /**
   * Öffentliche URL aus fester Basis (settings), da Cron/CLI keinen Host kennt.
   */
  private function publicUrl(Url $url): string {
    $base = rtrim((string) Settings::get('dc_public_base_url', ''), '/');
    if ($base === '') {
      return $url->setAbsolute()->toString();
    }
    return $base . $url->setAbsolute(FALSE)->toString();
  }

}
