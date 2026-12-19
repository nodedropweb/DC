<?php

declare(strict_types=1);

namespace Drupal\dc_bell\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\dc_bell\QuestionFollow;
use Drupal\taxonomy\TermInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Schaltet das Folgen einer Kategorie um (Link mit Token, nur für Angemeldete).
 */
final class FollowController extends ControllerBase {

  public function __construct(private readonly QuestionFollow $follow) {}

  public static function create(ContainerInterface $container): self {
    return new self($container->get('dc_bell.follow'));
  }

  public function toggle(TermInterface $taxonomy_term): RedirectResponse {
    $uid = (int) $this->currentUser()->id();
    if ($taxonomy_term->bundle() === 'categories' && $taxonomy_term->isPublished()) {
      $now = !$this->follow->isFollowingCategory($uid, (int) $taxonomy_term->id());
      $this->follow->setCategory($uid, (int) $taxonomy_term->id(), $now);
      $this->messenger()->addStatus($now
        ? $this->t('Du folgst jetzt der Kategorie „@name“. Neue Fragen darin erscheinen in der Glocke.', ['@name' => $taxonomy_term->label()])
        : $this->t('Du folgst der Kategorie „@name“ nicht mehr.', ['@name' => $taxonomy_term->label()]));
    }
    return new RedirectResponse(Url::fromRoute('dc_forum.category', ['taxonomy_term' => $taxonomy_term->id()])->toString());
  }

}
