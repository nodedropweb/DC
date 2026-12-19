<?php

declare(strict_types=1);

namespace Drupal\dc_community\Controller;

use Drupal\comment\CommentInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\dc_community\AcceptedAnswer;
use Drupal\dc_community\VoteManager;
use Drupal\node\NodeInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * POST-Endpunkte (CSRF-geschützt) für Votes und Akzeptierung.
 */
final class VoteController extends ControllerBase {

  public function __construct(
    private readonly VoteManager $votes,
    private readonly AcceptedAnswer $accepted,
  ) {}

  public static function create(ContainerInterface $container): static {
    return new static($container->get('dc_community.voting'), $container->get('dc_community.accepted_answer'));
  }

  public function vote(CommentInterface $comment, string $value): RedirectResponse {
    $this->assertVisible($comment);
    $user = $this->currentUser()->isAuthenticated() ? $this->entityTypeManager()->getStorage('user')->load($this->currentUser()->id()) : NULL;
    if (!$user) {
      throw new AccessDeniedHttpException();
    }
    try {
      if ($value === 'clear') {
        $this->votes->retract($comment, $user);
      }
      else {
        $this->votes->cast($comment, $user, $value === 'up' ? 1 : -1);
      }
    }
    catch (\InvalidArgumentException $e) {
      $this->messenger()->addWarning($e->getMessage());
    }
    return $this->back($comment);
  }

  public function accept(CommentInterface $comment): RedirectResponse {
    $this->assertVisible($comment);
    return $this->change($comment, TRUE);
  }

  public function unaccept(CommentInterface $comment): RedirectResponse {
    $this->assertVisible($comment);
    return $this->change($comment, FALSE);
  }

  public function helpful(CommentInterface $comment, string $value): RedirectResponse {
    $this->assertVisible($comment);
    $user = $this->entityTypeManager()->getStorage('user')->load($this->currentUser()->id());
    try {
      $this->accepted->setHelpful($comment, $value === 'on', $user);
    }
    catch (\InvalidArgumentException $e) {
      $this->messenger()->addWarning($e->getMessage());
    }
    return $this->back($comment);
  }

  public function solved(NodeInterface $node, string $value): RedirectResponse {
    if ($node->bundle() !== 'question' || !$node->isPublished() || !$node->access('view')) {
      throw new AccessDeniedHttpException();
    }
    $user = $this->entityTypeManager()->getStorage('user')->load($this->currentUser()->id());
    try {
      $this->accepted->setSolved($node, $value === 'solved', $user);
    }
    catch (\InvalidArgumentException $e) {
      $this->messenger()->addWarning($e->getMessage());
    }
    return new RedirectResponse($node->toUrl()->setAbsolute(FALSE)->toString());
  }

  private function change(CommentInterface $comment, bool $accept): RedirectResponse {
    $question = $comment->getCommentedEntity();
    $user = $this->entityTypeManager()->getStorage('user')->load($this->currentUser()->id());
    try {
      $accept
        ? $this->accepted->accept($question, $comment, $user)
        : $this->accepted->unaccept($question, $user);
    }
    catch (\InvalidArgumentException $e) {
      $this->messenger()->addWarning($e->getMessage());
    }
    return $this->back($comment);
  }

  private function assertVisible(CommentInterface $comment): void {
    if (!$comment->isPublished() || !$comment->access('view')) {
      throw new AccessDeniedHttpException();
    }
  }

  private function back(CommentInterface $comment): RedirectResponse {
    return new RedirectResponse($comment->permalink()->setAbsolute(FALSE)->toString());
  }

}
