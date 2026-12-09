<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Plugin\DefaultPluginManager;
use Drupal\mcp_server\Attribute\Tool;
use Drupal\mcp_server\Definition\ToolDefinition;
use Drupal\mcp_server\Event\ToolBuildEvent;
use Mcp\Server\Capability\Tool\NameValidator;
use Psr\Log\LoggerInterface;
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
    private readonly LoggerInterface $logger,
  ) {
    parent::__construct(
      'Plugin/mcp_server/Tool',
      $namespaces,
      $module_handler,
      ToolPluginInterface::class,
      Tool::class,
    );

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
   * Dispatches ToolBuildEvent for each definition, so the published name is
   * cached with the definitions. Like JSON:API's ResourceTypeBuildEvent, a
   * name is then the same on every request and for every user. The event is
   * the only way to change a tool definition: there is no alter hook.
   *
   * This runs after the parent drops definitions from modules that are not
   * installed, so those never take a name.
   *
   * Names are settled here, for the whole site, before any access check. If
   * two tools could end up with one name, the tool behind it would depend on
   * which tools the caller may use. A new name is therefore refused when it
   * fails MCP name validation, is another tool's plugin ID, or was already
   * given to another tool. Refusing it keeps the tool's previous name, which
   * no other tool can take.
   */
  protected function findDefinitions(): array {
    $definitions = parent::findDefinitions();
    $name_validator = new NameValidator();
    $renamed = [];
    foreach ($definitions as $plugin_id => $definition) {
      if (!$definition instanceof ToolDefinition) {
        continue;
      }
      $event = new ToolBuildEvent($definition, $definition->publishedName);
      $this->eventDispatcher->dispatch($event);
      $name = $event->getName();
      if ($name === $definition->publishedName) {
        continue;
      }
      if (!$name_validator->isValid($name)) {
        $this->logger->warning('Tool "@id" keeps its name: "@name" is not a valid MCP tool name.', [
          '@id' => $plugin_id,
          '@name' => $name,
        ]);
        continue;
      }
      $owner = isset($definitions[$name]) ? $name : ($renamed[$name] ?? NULL);
      if ($owner !== NULL) {
        $this->logger->warning('Tool "@id" keeps its name: "@name" is already used by tool "@owner".', [
          '@id' => $plugin_id,
          '@name' => $name,
          '@owner' => $owner,
        ]);
        continue;
      }
      $renamed[$name] = $plugin_id;
      $definitions[$plugin_id] = $definition->withPublishedName($name);
    }
    return $definitions;
  }

  /**
   * Gets the definition of the tool published under a name.
   *
   * Code that matches a called tool name to its definition must use this,
   * not the plugin ID, because a ToolBuildEvent subscriber may rename a tool.
   * Published names are unique, so at most one definition matches.
   */
  public function getDefinitionByPublishedName(string $name): ?ToolDefinition {
    foreach ($this->getDefinitions() as $definition) {
      if ($definition instanceof ToolDefinition && $definition->publishedName === $name) {
        return $definition;
      }
    }
    return NULL;
  }

}
