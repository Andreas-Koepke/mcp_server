<?php

declare(strict_types=1);

namespace Drupal\mcp_server_instructions_test\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\mcp_server\Entity\McpServer;

/**
 * Test implementation of hook_mcp_server_instructions_alter().
 *
 * Inert by default; a test opts in by setting the static flag, so a single
 * test run can exercise both the unaltered and altered code paths in one
 * process.
 */
final class TestInstructionsHooks {

  /**
   * Whether the hook should modify the instructions.
   *
   * @var bool
   */
  public static bool $enabled = FALSE;

  /**
   * The value the hook assigns when enabled.
   *
   * @var string|null
   */
  public static ?string $value = NULL;

  /**
   * The server entity received on the last invocation, for assertions.
   */
  public static ?McpServer $lastServer = NULL;

  /**
   * Implements hook_mcp_server_instructions_alter().
   */
  #[Hook('mcp_server_instructions_alter')]
  public function alterInstructions(?string &$instructions, McpServer $server): void {
    self::$lastServer = $server;
    if (self::$enabled) {
      $instructions = self::$value;
    }
  }

}
