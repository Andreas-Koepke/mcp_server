<?php

declare(strict_types=1);

namespace Drupal\mcp_server_discovery_test\Sdk;

use Mcp\Capability\Attribute\McpTool;

/**
 * An SDK attribute-discovered tool, registered outside the plugin system.
 */
final class DiscoveredTool {

  /**
   * Returns the input unchanged.
   */
  #[McpTool(name: 'discovery_bypass_tool', description: 'A tool registered through SDK attribute discovery.')]
  public function copy(string $text): string {
    return $text;
  }

}
