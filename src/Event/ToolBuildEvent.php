<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Event;

use Drupal\Component\EventDispatcher\Event;
use Drupal\mcp_server\Definition\ToolDefinition;

/**
 * Lets subscribers change the public name of a tool.
 *
 * A tool's public name is its plugin ID. MCP clients show tool names to end
 * users, so a site may want shorter or clearer ones. Subscribe to this class
 * name and call setPublicName(). A new name is refused when it fails the MCP
 * name validation, is another tool's plugin ID, or was already given to
 * another tool. The tool then keeps its previous name, and a warning is
 * logged.
 *
 * The event is dispatched once per tool when the tool definitions are
 * discovered, and the name is cached with them. A name must not depend on the
 * request or the user. When a subscriber's names change, rebuild the caches.
 *
 * The name is stored as ToolDefinition::$publicName. Code that matches a
 * called tool name to its definition must use
 * \Drupal\mcp_server\Plugin\ToolPluginManager::getDefinitionByPublicName().
 *
 * @code
 * public static function getSubscribedEvents(): array {
 *   return [ToolBuildEvent::class => 'onToolBuild'];
 * }
 *
 * public function onToolBuild(ToolBuildEvent $event): void {
 *   $name = $event->getPublicName();
 *   if (str_starts_with($name, 'mymodule_')) {
 *     $event->setPublicName(substr($name, strlen('mymodule_')));
 *   }
 * }
 * @endcode
 */
final class ToolBuildEvent extends Event {

  /**
   * The public name, until the plugin manager stores it on the definition.
   */
  private string $publicName;

  /**
   * Constructs a ToolBuildEvent.
   *
   * @param \Drupal\mcp_server\Definition\ToolDefinition $definition
   *   The tool's definition. Its public name is where the event starts.
   */
  public function __construct(
    public readonly ToolDefinition $definition,
  ) {
    $this->publicName = $definition->publicName;
  }

  /**
   * Gets the name MCP clients see for the tool.
   */
  public function getPublicName(): string {
    return $this->publicName;
  }

  /**
   * Sets the name MCP clients see for the tool.
   */
  public function setPublicName(string $name): void {
    $this->publicName = $name;
  }

}
