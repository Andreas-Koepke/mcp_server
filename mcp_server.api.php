<?php

/**
 * @file
 * Hooks provided by the MCP Server module.
 */

declare(strict_types=1);

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\mcp_server\Plugin\ToolPluginInterface;

/**
 * @addtogroup hooks
 * @{
 */

/**
 * Alters the server instructions sent at the MCP initialize handshake.
 *
 * The MCP protocol lets a server return a server-level "instructions" string
 * in its initialize response, delivered to every client on connect. The base
 * value comes from the "server_instructions" setting; implement this hook to
 * provide or refine it programmatically — for example, to point agents at a
 * companion module's tools. A NULL or empty result omits the field.
 *
 * @param string|null $instructions
 *   The instructions string, passed by reference. NULL when none is set.
 */
function hook_mcp_server_instructions_alter(?string &$instructions): void {
  if ($instructions === NULL || $instructions === '') {
    $instructions = 'Introspect this Drupal site before writing code.';
  }
}

/**
 * Controls whether an account may see and call a tool.
 *
 * Invoked alongside ToolPluginInterface::checkAccess() for the acting account
 * each time the server is built, which happens once per HTTP request and once
 * per STDIO run. Implement it to apply policy your module owns to tools it
 * did not write, such as OAuth scopes or a per-client allow list.
 *
 * Results are combined with the plugin's own result using andIf(), so this
 * hook can only narrow visibility. Return NULL to leave the tool as the
 * plugin decided; a neutral or forbidden result hides it. An allowed result
 * does not reveal a tool the plugin denies. A hidden tool is left out of
 * tools/list, and tools/call reports it as not found. A visible tool still
 * runs its own checks when it executes.
 *
 * Tool definitions are discovered and cached without an account, so put
 * per-account policy here rather than in a deriver or a definition alter.
 *
 * @param \Drupal\mcp_server\Plugin\ToolPluginInterface $tool
 *   The tool plugin. Its plugin ID is the tool's MCP name.
 * @param \Drupal\Core\Session\AccountInterface $account
 *   The account the server acts as.
 *
 * @return \Drupal\Core\Access\AccessResultInterface|null
 *   The access result with cacheability metadata, or NULL for no opinion.
 */
function hook_mcp_server_tool_access(ToolPluginInterface $tool, AccountInterface $account): ?AccessResultInterface {
  if ($tool->getPluginId() !== 'my_module_export') {
    return NULL;
  }
  return AccessResult::allowedIfHasPermission($account, 'export site data');
}

/**
 * @} End of "addtogroup hooks".
 */
