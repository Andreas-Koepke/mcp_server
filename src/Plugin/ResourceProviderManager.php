<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Plugin\DefaultPluginManager;

/**
 * Manages Resource Provider plugins.
 *
 * Discovers plugins annotated with #[ResourceProvider] that expose concrete
 * MCP resources (fully-qualified URIs) via the MCP protocol.
 */
final class ResourceProviderManager extends DefaultPluginManager {

  use WireSafeDerivativeSeparatorTrait;

  /**
   * Constructs a ResourceProviderManager object.
   */
  public function __construct(
    \Traversable $namespaces,
    CacheBackendInterface $cache_backend,
    ModuleHandlerInterface $module_handler,
  ) {
    parent::__construct(
      'Plugin/mcp_server/ResourceProvider',
      $namespaces,
      $module_handler,
      'Drupal\mcp_server\Plugin\ResourceProviderInterface',
      'Drupal\mcp_server\Attribute\ResourceProvider'
    );

    $this->alterInfo('mcp_server_resource_provider');
    $this->setCacheBackend($cache_backend, 'mcp_server_resource_provider_plugins', ['mcp_server:resource_providers']);
  }

  /**
   * Gets all available resource provider plugin definitions.
   *
   * @return array
   *   Array of plugin definitions keyed by plugin ID.
   */
  public function getAvailableDefinitions(): array {
    return $this->getDefinitions();
  }

}
