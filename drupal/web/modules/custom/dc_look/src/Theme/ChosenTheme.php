<?php

declare(strict_types=1);

namespace Drupal\dc_look\Theme;

use Drupal\Core\Extension\ThemeHandlerInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Theme\ThemeNegotiatorInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Nimmt das Theme, das der Besucher selbst gewählt hat (Cookie).
 */
final class ChosenTheme implements ThemeNegotiatorInterface {

  public const COOKIE = 'dc_layout';

  /**
   * Nur diese Themes sind wählbar; der Cookie-Wert kommt vom Besucher.
   */
  public const THEMES = ['dc_theme', 'dc_eu'];

  public function __construct(
    private readonly RequestStack $requestStack,
    private readonly ThemeHandlerInterface $themeHandler,
  ) {}

  public function applies(RouteMatchInterface $route_match): bool {
    return $this->chosen() !== NULL;
  }

  public function determineActiveTheme(RouteMatchInterface $route_match): ?string {
    return $this->chosen();
  }

  private function chosen(): ?string {
    $value = $this->requestStack->getCurrentRequest()?->cookies->all()[self::COOKIE] ?? NULL;
    return in_array($value, self::THEMES, TRUE) && $this->themeHandler->themeExists($value) ? $value : NULL;
  }

}
