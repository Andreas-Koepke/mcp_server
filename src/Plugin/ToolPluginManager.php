<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Plugin\DefaultPluginManager;
use Drupal\mcp_server\Attribute\Tool;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Manages Tool plugins.
 *
 * This plugin manager discovers and manages tool plugins that expose
 * functionality through the MCP protocol.
 */
final class ToolPluginManager extends DefaultPluginManager {

  use DotDerivativeSeparatorTrait;

  /**
   * Constructs a ToolPluginManager object.
   *
   * @param \Traversable $namespaces
   *   An object that implements \Traversable which contains the root
   *   paths keyed by the corresponding namespace to look for plugin
   *   implementations.
   * @param \Drupal\Core\Cache\CacheBackendInterface $cache_backend
   *   Cache backend instance to use.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $module_handler
   *   The module handler.
   * @param \Symfony\Component\DependencyInjection\ContainerInterface $container
   *   The service container for dependency injection.
   * @param \Psr\Log\LoggerInterface $logger
   *   The logger service.
   */
  public function __construct(
    \Traversable $namespaces,
    CacheBackendInterface $cache_backend,
    ModuleHandlerInterface $module_handler,
    private readonly ContainerInterface $container,
    private readonly LoggerInterface $logger,
  ) {
    parent::__construct(
      'Plugin/Tool',
      $namespaces,
      $module_handler,
      ToolPluginInterface::class,
      Tool::class,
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
      return $plugin_class::create(
        $this->container,
        $configuration,
        $plugin_id,
        $plugin_definition
      );
    }

    return new $plugin_class($configuration, $plugin_id, $plugin_definition);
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
   * Yields deduplicated bindings from all enabled plugins.
   *
   * When two plugins register the same mcpName the first one wins
   * and a warning is logged for the collision. Names not matching
   * the MCP NameValidator pattern are also skipped with a warning.
   *
   * Each yielded entry pairs the registration with the plugin instance
   * that produced it, so callers (e.g. the server factory) can register
   * the plugin as the SDK runtime handler without instantiating it again.
   *
   * @return iterable<array{0: \Drupal\mcp_server\Plugin\ToolRegistration, 1: \Drupal\mcp_server\Plugin\ToolPluginInterface}>
   *   Tuples of [registration, plugin] from all enabled plugins.
   */
  public function getRegistrations(): iterable {
    $seen = [];
    // Pattern for valid MCP tool names per NameValidator.
    $valid_pattern = '/^[a-zA-Z0-9_.\-]{1,64}$/';

    foreach ($this->getDefinitions() as $plugin_id => $definition) {
      try {
        $plugin = $this->createInstance($plugin_id);
        if (!$plugin instanceof ToolPluginInterface) {
          continue;
        }

        if (!$plugin->isEnabled()) {
          continue;
        }

        $registration = $plugin->getRegistration();

        if (!preg_match($valid_pattern, $registration->mcpName)) {
          $this->logger->warning(
            'Skipping tool "@name" from plugin "@id": name is not valid per MCP NameValidator.',
            [
              '@name' => $registration->mcpName,
              '@id' => $plugin_id,
            ]
          );
          continue;
        }

        if (isset($seen[$registration->mcpName])) {
          $this->logger->warning(
            'Duplicate MCP tool name "@name" from plugin "@new" ignored; already registered by "@existing".',
            [
              '@name' => $registration->mcpName,
              '@new' => $plugin_id,
              '@existing' => $seen[$registration->mcpName],
            ]
          );
          continue;
        }

        $seen[$registration->mcpName] = $plugin_id;
        yield [$registration, $plugin];
      }
      catch (\Exception $e) {
        $this->logger->error(
          'Failed to get registration from plugin "@id": @message',
          [
            '@id' => $plugin_id,
            '@message' => $e->getMessage(),
          ]
        );
      }
    }
  }

  /**
   * Gets a specific tool registration by MCP wire name.
   *
   * @param string $mcpName
   *   The MCP wire name of the tool (encoded plugin ID).
   *
   * @return \Drupal\mcp_server\Plugin\ToolRegistration|null
   *   The tool registration, or NULL if not found.
   */
  public function getTool(string $mcpName): ?ToolRegistration {
    foreach ($this->getRegistrations() as [$registration]) {
      if ($registration->mcpName === $mcpName) {
        return $registration;
      }
    }
    return NULL;
  }

}
