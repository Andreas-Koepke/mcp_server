<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Component\Plugin\PluginBase;
use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Base class for Resource Template plugins.
 *
 * Provides common functionality and helper methods for resource template
 * plugins that expose Drupal data through the MCP protocol.
 */
abstract class ResourceTemplateBase extends PluginBase implements ResourceTemplateInterface, ContainerFactoryPluginInterface {

  use StringTranslationTrait;

  /**
   * Constructs a ResourceTemplateBase object.
   *
   * @param array $configuration
   *   A configuration array containing information about the plugin instance.
   * @param string $plugin_id
   *   The plugin ID for the plugin instance.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager service.
   * @param \Drupal\Core\Session\AccountProxyInterface $currentUser
   *   The current user service.
   */
  public function __construct(
    array $configuration,
    string $plugin_id,
    mixed $plugin_definition,
    protected readonly EntityTypeManagerInterface $entityTypeManager,
    protected readonly AccountProxyInterface $currentUser,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(
    ContainerInterface $container,
    array $configuration,
    $plugin_id,
    $plugin_definition,
  ): static {
    // @phpstan-ignore new.static
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('entity_type.manager'),
      $container->get('current_user'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getResourceType(): string {
    return $this->pluginDefinition['id'];
  }

  /**
   * {@inheritdoc}
   */
  public function getTitle(): TranslatableMarkup {
    return $this->pluginDefinition['label'];
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription(): ?TranslatableMarkup {
    return $this->pluginDefinition['description'] ?? NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function getDependencies(): array {
    return $this->pluginDefinition['dependencies'] ?? [];
  }

  /**
   * {@inheritdoc}
   */
  public function checkAccess(string $uri, AccountInterface $account): AccessResultInterface {
    // Default implementation denies access - subclasses must override.
    return AccessResult::forbidden('Resource access not implemented');
  }

  /**
   * Parses a resource URI into components.
   *
   * This helper method extracts entity type and entity ID from URIs following
   * the pattern 'drupal://entity/{entity_type}/{entity_id}'.
   *
   * @param string $uri
   *   URI in format 'drupal://entity/{entity_type}/{entity_id}'.
   *
   * @return array{entity_type: string, entity_id: string}|null
   *   Associative array with 'entity_type' and 'entity_id' keys, or NULL if
   *   the URI doesn't match the expected pattern.
   */
  protected function parseUri(string $uri): ?array {
    // Pattern: drupal://entity/{entity_type}/{entity_id}.
    if (!preg_match('#^drupal://entity/([^/]+)/(.+)$#', $uri, $matches)) {
      return NULL;
    }

    return [
      'entity_type' => $matches[1],
      'entity_id' => $matches[2],
    ];
  }

}
