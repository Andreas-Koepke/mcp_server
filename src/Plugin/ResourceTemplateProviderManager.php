<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Plugin\DefaultPluginManager;

/**
 * Manages Resource Template Provider plugins.
 *
 * This plugin manager discovers and manages resource template provider
 * plugins that expose different types of Drupal data through the MCP
 * protocol via parameterized URI templates.
 */
final class ResourceTemplateProviderManager extends DefaultPluginManager {

  use WireSafeDerivativeSeparatorTrait;

  /**
   * Constructs a ResourceTemplateProviderManager object.
   */
  public function __construct(
    \Traversable $namespaces,
    CacheBackendInterface $cache_backend,
    ModuleHandlerInterface $module_handler,
  ) {
    parent::__construct(
      'Plugin/mcp_server/ResourceTemplateProvider',
      $namespaces,
      $module_handler,
      'Drupal\mcp_server\Plugin\ResourceTemplateProviderInterface',
      'Drupal\mcp_server\Attribute\ResourceTemplateProvider'
    );

    $this->alterInfo('mcp_server_resource_template_provider');
    $this->setCacheBackend($cache_backend, 'mcp_server_resource_template_provider_plugins', ['mcp_server:resource_templates']);
  }

  /**
   * Gets all available resource template provider plugin definitions.
   *
   * @return array
   *   Array of plugin definitions keyed by plugin ID.
   */
  public function getAvailableDefinitions(): array {
    return $this->getDefinitions();
  }

}
