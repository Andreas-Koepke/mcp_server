<?php

/**
 * @file
 * Hooks provided by the MCP Server module.
 */

declare(strict_types=1);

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
 * Alters the name a tool is published under.
 *
 * A tool is published under its plugin ID. MCP clients show tool names to
 * end users, so a site may want shorter or clearer ones. A tool whose new
 * name fails the MCP name validation is not published. When two tools end up
 * with the same name, only the first is published. Both cases log a warning.
 *
 * Code that matches a called tool name to its definition must use
 * \Drupal\mcp_server\Plugin\ToolPluginManager::getPublishedName().
 *
 * @param string $name
 *   The published name, passed by reference. Starts as the plugin ID.
 * @param \Drupal\mcp_server\Definition\ToolDefinition $definition
 *   The tool's definition.
 */
function hook_mcp_server_tool_name_alter(string &$name, \Drupal\mcp_server\Definition\ToolDefinition $definition): void {
  if (str_starts_with($name, 'mymodule_')) {
    $name = substr($name, strlen('mymodule_'));
  }
}

/**
 * @} End of "addtogroup hooks".
 */
