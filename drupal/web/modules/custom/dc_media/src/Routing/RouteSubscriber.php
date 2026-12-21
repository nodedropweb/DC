<?php

declare(strict_types=1);

namespace Drupal\dc_media\Routing;

use Drupal\Core\Routing\RouteSubscriberBase;
use Symfony\Component\Routing\RouteCollection;

/**
 * Hängt die Prüfung der Upload-Regel an die Upload-Adresse von CKEditor 5 (ADR-0082).
 */
final class RouteSubscriber extends RouteSubscriberBase {

  protected function alterRoutes(RouteCollection $collection): void {
    $collection->get('ckeditor5.upload_image')?->addRequirements(['_dc_media_forum_upload' => 'TRUE']);
  }

}
