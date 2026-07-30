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
 * value comes from the server entity's "server_instructions" property;
 * implement this hook to provide or refine it programmatically — for
 * example, to point agents at a companion module's tools. A NULL or empty
 * result omits the field.
 *
 * @param string|null $instructions
 *   The instructions string, passed by reference. NULL when none is set.
 * @param \Drupal\mcp_server\Entity\McpServer $server
 *   The MCP server entity being built, letting implementations vary the
 *   instructions per server.
 */
function hook_mcp_server_instructions_alter(?string &$instructions, \Drupal\mcp_server\Entity\McpServer $server): void {
  if ($server->isDefaultServer() && ($instructions === NULL || $instructions === '')) {
    $instructions = 'Introspect this Drupal site before writing code.';
  }
}

/**
 * @} End of "addtogroup hooks".
 */
