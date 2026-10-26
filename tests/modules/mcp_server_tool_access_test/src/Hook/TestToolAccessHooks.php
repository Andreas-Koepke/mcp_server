<?php

declare(strict_types=1);

namespace Drupal\mcp_server_tool_access_test\Hook;

use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Session\AccountInterface;
use Drupal\mcp_server\Plugin\ToolPluginInterface;

/**
 * Test implementation of hook_mcp_server_tool_access().
 *
 * Inert by default; a test opts in by assigning a result per tool, so a
 * single test run can exercise every result type in one process.
 */
final class TestToolAccessHooks {

  /**
   * The results the hook returns, keyed by tool plugin ID.
   *
   * A tool without an entry gets NULL.
   *
   * @var array<string, \Drupal\Core\Access\AccessResultInterface>
   */
  public static array $results = [];

  /**
   * The ID of the last account the hook saw, keyed by tool plugin ID.
   *
   * @var array<string, int>
   */
  public static array $accounts = [];

  /**
   * Implements hook_mcp_server_tool_access().
   */
  #[Hook('mcp_server_tool_access')]
  public function toolAccess(ToolPluginInterface $tool, AccountInterface $account): ?AccessResultInterface {
    self::$accounts[$tool->getPluginId()] = (int) $account->id();
    return self::$results[$tool->getPluginId()] ?? NULL;
  }

}
