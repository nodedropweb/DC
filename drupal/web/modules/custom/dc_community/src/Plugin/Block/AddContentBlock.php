<?php

declare(strict_types=1);

namespace Drupal\dc_community\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Knöpfe zum Beitragen: Frage, Handbuch-Beitrag, Veranstaltung, Ausschreibung.
 *
 * Angemeldete Mitglieder sehen, was sie anlegen dürfen. Gäste sehen eine Einladung zum Anmelden.
 */
#[Block(id: 'dc_community_add_content', admin_label: new TranslatableMarkup('Inhalt hinzufügen'), category: new TranslatableMarkup('Drupal Center'))]
final class AddContentBlock extends BlockBase implements ContainerFactoryPluginInterface {

  public const TYPES = [
    'question' => ['Frage stellen', '?'],
    'guide' => ['Handbuch-Beitrag einreichen', '✎'],
    'event' => ['Veranstaltung eintragen', '◷'],
    'tender' => ['Projekt ausschreiben', '▤'],
  ];

  /**
   * @param array<string,mixed> $configuration
   */
  public function __construct(array $configuration, string $plugin_id, mixed $plugin_definition, private readonly EntityTypeManagerInterface $entityTypeManager, private readonly AccountProxyInterface $account) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * @param array<string,mixed> $configuration
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static($configuration, $plugin_id, $plugin_definition, $container->get('entity_type.manager'), $container->get('current_user'));
  }

  /**
   * @return array<string,mixed>
   */
  public function build(): array {
    $items = [];
    $login = '';
    $register = '';
    if ($this->account->isAuthenticated()) {
      $handler = $this->entityTypeManager->getAccessControlHandler('node');
      foreach (self::TYPES as $type => [$label, $icon]) {
        if ($this->entityTypeManager->getStorage('node_type')->load($type) && $handler->createAccess($type, $this->account)) {
          $items[] = ['label' => (string) $this->t($label), 'icon' => $icon, 'url' => Url::fromRoute('node.add', ['node_type' => $type])->toString()];
        }
      }
      if (!$items) {
        return [];
      }
    }
    else {
      $login = Url::fromRoute('user.login')->toString();
      if (\Drupal::config('user.settings')->get('register') !== 'admin_only') {
        $register = Url::fromRoute('user.register')->toString();
      }
    }
    return [
      '#type' => 'component',
      '#component' => 'dc_theme:add-content',
      '#props' => ['items' => $items, 'login_url' => $login, 'register_url' => $register],
    ];
  }

  /**
   * @return list<string>
   */
  public function getCacheContexts(): array {
    return ['user.permissions'];
  }

  /**
   * @return list<string>
   */
  public function getCacheTags(): array {
    return ['config:node_type_list', 'config:user.settings'];
  }

}
