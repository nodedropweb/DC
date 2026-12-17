<?php

declare(strict_types=1);

namespace Drupal\dc_oidc;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ServiceModifierInterface;
use Drupal\dc_oidc\OpenIdConnect\NonceIdTokenResponse;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Tauscht die ID-Token-Antwort von simple_oauth gegen die nonce-fähige Variante.
 */
final class DcOidcServiceProvider implements ServiceModifierInterface {

  public function alter(ContainerBuilder $container): void {
    if ($container->hasDefinition('simple_oauth.server.response_type')) {
      $container->getDefinition('simple_oauth.server.response_type')
        ->setClass(NonceIdTokenResponse::class)
        ->addArgument(NULL)
        ->addArgument(new Reference('dc_oidc.nonce_store'));
    }
  }

}
