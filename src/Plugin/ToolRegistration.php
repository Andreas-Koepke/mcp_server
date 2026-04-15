<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Core\Config\Entity\ConfigEntityInterface;

/**
 * Immutable data object describing a single MCP tool registration.
 *
 * Each tool plugin may yield one or more registrations. The MCP
 * server uses these to build the tool catalogue exposed to clients.
 */
final readonly class ToolRegistration {

  /**
   * Constructs a ToolRegistration object.
   *
   * @param string $mcpName
   *   The MCP-visible tool name (e.g. "tool_api:my_tool").
   * @param string $description
   *   Human-readable description of the tool.
   * @param array $inputSchema
   *   JSON Schema describing the tool's input parameters.
   * @param string $pluginId
   *   The tool plugin ID that owns this registration.
   * @param \Drupal\Core\Config\Entity\ConfigEntityInterface|null $configEntity
   *   Optional config entity backing this registration.
   */
  public function __construct(
    public string $mcpName,
    public string $description,
    public array $inputSchema,
    public string $pluginId,
    public ?ConfigEntityInterface $configEntity = NULL,
  ) {}

}
