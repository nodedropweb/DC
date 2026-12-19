<?php

declare(strict_types=1);

namespace Drupal\dc_community\Controller;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Cache\CacheableResponse;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Render\RendererInterface;
use Drupal\dc_community\Badge\BadgeEngine;
use Drupal\dc_community\Drupalorg\Projects;
use Drupal\dc_community\Reputation;
use Drupal\user\UserInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Mini-Profil als HTML-Schnipsel für die Karte am Autorennamen (ADR-0051).
 *
 * Zeigt nur, was auch im öffentlichen Profil steht.
 */
final class CardController extends ControllerBase {

  public function __construct(
    private readonly Reputation $reputation,
    private readonly BadgeEngine $badges,
    private readonly Projects $projects,
    private readonly RendererInterface $renderer,
  ) {}

  public static function create(ContainerInterface $container): self {
    return new self($container->get('dc_community.reputation'), $container->get('dc_community.badges'), $container->get('dc_community.projects'), $container->get('renderer'));
  }

  public function card(UserInterface $user): CacheableResponse {
    if ($user->isBlocked() || $user->isAnonymous()) {
      throw new NotFoundHttpException();
    }
    $uid = (int) $user->id();
    $stats = $this->reputation->stats($uid);
    $role = '';
    if ($user->hasField('field_dc_role') && !$user->get('field_dc_role')->isEmpty()) {
      $value = (string) $user->get('field_dc_role')->value;
      $role = (string) ($user->get('field_dc_role')->getFieldDefinition()->getFieldStorageDefinition()->getSetting('allowed_values')[$value] ?? '');
    }
    $badges = $this->badges->forUser($uid);
    usort($badges, static fn (array $a, array $b): int => [$a['type'], -$a['awarded']] <=> [$b['type'], -$b['awarded']]);
    $top = array_map(static fn (array $b): array => array_intersect_key($b, array_flip(['id', 'label', 'description', 'type', 'type_name', 'image', 'url'])), array_slice($badges, 0, 5));
    $name = $user->getDisplayName();
    $dname = $this->projects->username($uid);
    $verified = array_filter($this->projects->list($uid), static fn (array $r): bool => (bool) $r['verified']);
    $build = [
      '#type' => 'component',
      '#component' => 'dc_theme:hovercard',
      '#props' => [
        'name' => $name,
        'hue' => crc32($name) % 12,
        'url' => $user->toUrl()->toString(),
        'role' => $role,
        'reputation' => $this->reputation->score($stats),
        'answers' => $stats['answers'],
        'accepted' => $stats['accepted'],
        'since' => (int) date('Y', (int) $user->getCreatedTime()),
        'badges' => $top,
        'badge_total' => count($badges),
        'drupalorg_url' => $dname !== '' ? Projects::profileUrl($dname) : '',
        'drupalorg_name' => $dname,
        'projects_verified' => count($verified),
      ],
    ];
    $response = new CacheableResponse((string) $this->renderer->renderInIsolation($build));
    $meta = (new CacheableMetadata())->setCacheMaxAge(300)->setCacheContexts(['user.permissions'])
      ->setCacheTags([BadgeEngine::userTag($uid), 'user:' . $uid, 'config:dc_community.badges', 'comment_list', 'node_list']);
    $response->addCacheableDependency($meta);
    $response->headers->set('Content-Type', 'text/html; charset=UTF-8');
    return $response;
  }

}
