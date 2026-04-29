<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Core\Config\Entity\ConfigEntityInterface;

/**
 * Immutable data object describing a single MCP tool registration.
 *
 * Each plugin instance represents exactly one tool. The MCP server
 * uses these to build the tool catalogue exposed to clients.
 */
final readonly class ToolRegistration {

  /**
   * Constructs a ToolRegistration object.
   *
   * @param string $mcpName
   *   The MCP-visible tool name (e.g. "echo", "tool_api.my_tool").
   * @param string $description
   *   Human-readable description of the tool.
   * @param array $inputSchema
   *   JSON Schema describing the tool's input parameters.
   * @param string $pluginId
   *   The tool plugin ID that owns this registration.
   * @param string|null $title
   *   Optional human-readable title for display in UI clients.
   * @param \Drupal\Core\Config\Entity\ConfigEntityInterface|null $configEntity
   *   Optional config entity backing this registration.
   * @param array|null $outputSchema
   *   Optional JSON Schema for the tool's output. NULL means no schema
   *   declared.
   * @param array $annotations
   *   MCP annotations keyed by PHP-ergonomic names: readOnly,
   *   destructive, idempotent, openWorld.
   */
  public function __construct(
    public string $mcpName,
    public string $description,
    public array $inputSchema,
    public string $pluginId,
    public ?string $title = NULL,
    public ?ConfigEntityInterface $configEntity = NULL,
    public ?array $outputSchema = NULL,
    public array $annotations = [],
  ) {}

}
