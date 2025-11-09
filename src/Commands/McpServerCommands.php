<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Commands;

use Drush\Attributes as CLI;
use Drush\Commands\DrushCommands;
use Mcp\Server;
use Mcp\Server\Transport\StdioTransport;

/**
 * Drush commands for MCP Server.
 *
 * Provides STDIO transport for MCP server, allowing AI assistants to interact
 * with Drupal via standard input/output streams.
 */
final class McpServerCommands extends DrushCommands {

  /**
   * Constructs a new McpServerCommands object.
   */
  public function __construct(
    private readonly Server $mcpServer,
  ) {
    parent::__construct();
  }

  /**
   * Start MCP server with STDIO transport.
   *
   * This command starts an MCP server that communicates via standard
   * input/output. It's designed to be used with AI assistant clients like
   * Claude Desktop.
   *
   * Example usage in MCP client configuration (e.g., Claude Desktop):
   * @code
   * {
   *   "mcpServers": {
   *     "drupal": {
   *       "command": "vendor/bin/drush",
   *       "args": ["mcp:server"]
   *     }
   *   }
   * }
   * @endcode
   */
  #[CLI\Command(name: 'mcp:server', aliases: ['mcps'])]
  #[CLI\Usage(name: 'drush mcp:server', description: 'Start the MCP server with STDIO transport')]
  public function server(): void {
    try {
      $this->logger()->info('Starting MCP server with STDIO transport...');

      $transport = new StdioTransport();
      $this->mcpServer->run($transport);

      $this->logger()->info('MCP server stopped.');
    }
    catch (\Exception $e) {
      $this->logger()->error('MCP server error: @message', [
        '@message' => $e->getMessage(),
      ]);
      throw $e;
    }
  }

}
