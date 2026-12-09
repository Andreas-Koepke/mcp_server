<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Event;

use Drupal\Component\EventDispatcher\Event;
use Drupal\mcp_server\Definition\ToolDefinition;

/**
 * Lets subscribers change the name a tool is published under.
 *
 * A tool is published under its plugin ID. MCP clients show tool names to end
 * users, so a site may want shorter or clearer ones. Subscribe to this class
 * name and call setName(). A new name is refused when it fails the MCP name
 * validation, is another tool's plugin ID, or was already given to another
 * tool. The tool then keeps its previous name, and a warning is logged.
 *
 * The event is dispatched once per tool when the tool definitions are
 * discovered, and the name is cached with them. A name must not depend on the
 * request or the user. When a subscriber's names change, rebuild the caches.
 *
 * The name is stored as ToolDefinition::$publishedName. Code that matches a
 * called tool name to its definition must use
 * \Drupal\mcp_server\Plugin\ToolPluginManager::getDefinitionByPublishedName().
 *
 * @code
 * public static function getSubscribedEvents(): array {
 *   return [ToolBuildEvent::class => 'onToolBuild'];
 * }
 *
 * public function onToolBuild(ToolBuildEvent $event): void {
 *   $name = $event->getName();
 *   if (str_starts_with($name, 'mymodule_')) {
 *     $event->setName(substr($name, strlen('mymodule_')));
 *   }
 * }
 * @endcode
 */
final class ToolBuildEvent extends Event {

  /**
   * Constructs a ToolBuildEvent.
   *
   * @param \Drupal\mcp_server\Definition\ToolDefinition $definition
   *   The tool's definition.
   * @param string $name
   *   The published name. Starts as the plugin ID.
   */
  public function __construct(
    public readonly ToolDefinition $definition,
    private string $name,
  ) {}

  /**
   * Gets the name the tool is published under.
   */
  public function getName(): string {
    return $this->name;
  }

  /**
   * Sets the name the tool is published under.
   */
  public function setName(string $name): void {
    $this->name = $name;
  }

}
