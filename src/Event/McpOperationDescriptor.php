<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Event;

use Drupal\Core\Config\Entity\ConfigEntityInterface;

/**
 * Describes an MCP operation for authorization decisions.
 */
final readonly class McpOperationDescriptor {

  /**
   * Creates a new McpOperationDescriptor.
   *
   * @param string $type
   *   The operation type (tool, resource, prompt).
   * @param string $name
   *   The operation name.
   * @param string $pluginId
   *   The plugin ID.
   * @param \Drupal\Core\Config\Entity\ConfigEntityInterface|null $configEntity
   *   The config entity, if any.
   */
  public function __construct(
    public string $type,
    public string $name,
    public string $pluginId,
    public ?ConfigEntityInterface $configEntity = NULL,
  ) {}

}
