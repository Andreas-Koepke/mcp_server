<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Plugin\DefaultPluginManager;
use Drupal\mcp_server\Attribute\Tool;
use Drupal\mcp_server\Definition\ToolDefinition;
use Drupal\mcp_server\Event\ToolBuildEvent;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Manages Tool plugins.
 *
 * This plugin manager discovers and manages tool plugins that expose
 * functionality through the MCP protocol.
 */
final class ToolPluginManager extends DefaultPluginManager {

  use WireSafeDerivativeSeparatorTrait;

  /**
   * Constructs a ToolPluginManager object.
   */
  public function __construct(
    \Traversable $namespaces,
    CacheBackendInterface $cache_backend,
    ModuleHandlerInterface $module_handler,
    private readonly EventDispatcherInterface $eventDispatcher,
  ) {
    parent::__construct(
      'Plugin/mcp_server/Tool',
      $namespaces,
      $module_handler,
      ToolPluginInterface::class,
      Tool::class,
    );

    $this->alterInfo('mcp_server_tool');
    $this->setCacheBackend($cache_backend, 'mcp_server_tool_plugins', ['mcp_server:tools']);
  }

  /**
   * Gets all available tool plugin definitions.
   *
   * @return array<string, \Drupal\mcp_server\Definition\ToolDefinition>
   *   Array of typed plugin definitions keyed by plugin ID.
   */
  public function getAvailableDefinitions(): array {
    return $this->getDefinitions();
  }

  /**
   * {@inheritdoc}
   *
   * Dispatches ToolBuildEvent for each definition after the alter hook, so
   * the published name is cached with the definitions. Like JSON:API's
   * ResourceTypeBuildEvent, a name is then the same on every request and for
   * every user.
   */
  protected function alterDefinitions(&$definitions) {
    parent::alterDefinitions($definitions);
    foreach ($definitions as $plugin_id => $definition) {
      if (!$definition instanceof ToolDefinition) {
        continue;
      }
      $event = new ToolBuildEvent($definition, $definition->publishedName);
      $this->eventDispatcher->dispatch($event);
      if ($event->getName() !== $definition->publishedName) {
        $definitions[$plugin_id] = $definition->withPublishedName($event->getName());
      }
    }
  }

  /**
   * Gets the name a tool is published under.
   *
   * The plugin ID, unless a ToolBuildEvent subscriber changed it. Code that
   * matches a called tool name to its definition must compare with this name,
   * not with the plugin ID.
   */
  public function getPublishedName(ToolDefinition $definition): string {
    return $definition->publishedName;
  }

}
