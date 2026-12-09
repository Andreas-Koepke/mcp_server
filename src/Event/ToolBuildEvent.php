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
 * name and call setName(). A tool whose new name fails the MCP name validation
 * is not published. When two tools end up with the same name, only the first
 * is published. Both cases log a warning.
 *
 * Code that matches a called tool name to its definition must use
 * \Drupal\mcp_server\Plugin\ToolPluginManager::getPublishedName(), which
 * dispatches this event.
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
