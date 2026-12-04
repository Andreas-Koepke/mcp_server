<?php

declare(strict_types=1);

namespace Drupal\mcp_server_tool_name_test\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\mcp_server\Definition\ToolDefinition;

/**
 * Test implementation of hook_mcp_server_tool_name_alter().
 *
 * Renames the tools a test lists in the static map, so one process can
 * exercise several renames.
 */
final class TestToolNameHooks {

  /**
   * New names keyed by plugin ID.
   *
   * @var array<string, string>
   */
  public static array $names = [];

  /**
   * Implements hook_mcp_server_tool_name_alter().
   */
  #[Hook('mcp_server_tool_name_alter')]
  public function alterToolName(string &$name, ToolDefinition $definition): void {
    $name = self::$names[$definition->id()] ?? $name;
  }

}
