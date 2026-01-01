<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Plugin\DefaultPluginManager;
use Drupal\Core\Plugin\Discovery\AttributeClassDiscovery;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Manages Tool plugins.
 *
 * This plugin manager discovers and manages tool plugins that expose
 * functionality through the MCP protocol.
 */
final class ToolPluginManager extends DefaultPluginManager {

  /**
   * Constructs a ToolPluginManager object.
   *
   * @param \Traversable $namespaces
   *   An object that implements \Traversable which contains the root paths
   *   keyed by the corresponding namespace to look for plugin implementations.
   * @param \Drupal\Core\Cache\CacheBackendInterface $cache_backend
   *   Cache backend instance to use.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $module_handler
   *   The module handler.
   * @param \Symfony\Component\DependencyInjection\ContainerInterface $container
   *   The service container for dependency injection.
   */
  public function __construct(
    \Traversable $namespaces,
    CacheBackendInterface $cache_backend,
    ModuleHandlerInterface $module_handler,
    private readonly ContainerInterface $container,
  ) {
    parent::__construct(
      'Plugin/Tool',
      $namespaces,
      $module_handler,
      'Drupal\mcp_server\Plugin\ToolPluginInterface',
      'Drupal\mcp_server\Attribute\Tool'
    );

    // Use attribute-based discovery for PHP 8 attributes.
    $this->discovery = new AttributeClassDiscovery(
      $this->subdir,
      $namespaces,
      'Drupal\mcp_server\Attribute\Tool'
    );

    $this->alterInfo('mcp_server_tool');
    $this->setCacheBackend($cache_backend, 'mcp_server_tool_plugins', ['mcp_server:tools']);
  }

  /**
   * {@inheritdoc}
   */
  public function createInstance($plugin_id, array $configuration = []) {
    $plugin_definition = $this->getDefinition($plugin_id);
    $plugin_class = $plugin_definition['class'];

    // Use create() method if it exists for dependency injection.
    if (is_callable([$plugin_class, 'create'])) {
      $instance = $plugin_class::create(
        $this->container,
        $configuration,
        $plugin_id,
        $plugin_definition
      );
    }
    else {
      $instance = new $plugin_class($configuration, $plugin_id, $plugin_definition);
    }

    return $instance;
  }

  /**
   * Gets all available tool plugin definitions.
   *
   * @return array
   *   Array of plugin definitions keyed by plugin ID.
   */
  public function getAvailableDefinitions(): array {
    return $this->getDefinitions();
  }

  /**
   * Gets all tools from all plugins.
   *
   * @return array
   *   Array of tool definitions keyed by full tool ID (plugin_id:tool_id).
   *   Each entry includes the tool definition plus:
   *   - plugin_id: string - The plugin ID
   *   - full_id: string - Full tool ID (plugin_id:tool_id)
   */
  public function getAllTools(): array {
    $all_tools = [];

    foreach ($this->getDefinitions() as $plugin_id => $definition) {
      try {
        $plugin = $this->createInstance($plugin_id);
        if (!$plugin instanceof ToolPluginInterface) {
          continue;
        }

        foreach ($plugin->getTools() as $tool) {
          $tool_id = $tool['id'] ?? '';
          $full_id = $plugin_id . ':' . $tool_id;
          $all_tools[$full_id] = $tool + [
            'plugin_id' => $plugin_id,
            'full_id' => $full_id,
          ];
        }
      }
      catch (\Exception) {
        // Skip plugins that fail to instantiate.
        continue;
      }
    }

    return $all_tools;
  }

  /**
   * Gets a specific tool by full ID.
   *
   * @param string $fullToolId
   *   Full tool ID in format plugin_id:tool_id.
   *
   * @return array|null
   *   Tool definition array, or NULL if not found.
   */
  public function getTool(string $fullToolId): ?array {
    $all_tools = $this->getAllTools();
    return $all_tools[$fullToolId] ?? NULL;
  }

  /**
   * Parses a full tool ID into plugin ID and tool ID.
   *
   * @param string $fullToolId
   *   Full tool ID in format plugin_id:tool_id.
   *
   * @return array{plugin_id: string, tool_id: string}|null
   *   Array with plugin_id and tool_id, or NULL if invalid format.
   */
  public function parseToolId(string $fullToolId): ?array {
    $parts = explode(':', $fullToolId, 2);
    if (count($parts) !== 2) {
      return NULL;
    }

    return [
      'plugin_id' => $parts[0],
      'tool_id' => $parts[1],
    ];
  }

}
