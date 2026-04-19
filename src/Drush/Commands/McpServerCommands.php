<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Drush\Commands;

use Drupal\mcp_server\Exception\McpAuthorizationDeniedException;
use Drush\Attributes as CLI;
use Drush\Commands\AutowireTrait;
use Drush\Commands\DrushCommands;
use Mcp\Server;
use Mcp\Server\Transport\StdioTransport;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Drush commands for MCP Server.
 *
 * Provides STDIO transport for MCP server, allowing AI assistants to interact
 * with Drupal via standard input/output streams.
 */
final class McpServerCommands extends DrushCommands {

  use AutowireTrait;

  /**
   * Constructs a new McpServerCommands object.
   */
  public function __construct(
    #[Autowire(service: 'mcp_server.server')]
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
    catch (McpAuthorizationDeniedException $e) {
      $error_code = $e->httpStatus === 401 ? -32001 : -32003;
      $this->logger()->info(
        'Authorization denied (HTTP @status): @reason',
        [
          '@status' => $e->httpStatus,
          '@reason' => $e->getMessage(),
        ],
      );

      $error_response = json_encode([
        'jsonrpc' => '2.0',
        'error' => [
          'code' => $error_code,
          'message' => $e->getMessage(),
        ],
        'id' => NULL,
      ]);

      fwrite(STDOUT, $error_response . "\n");
      throw $e;
    }
    catch (\Exception $e) {
      $this->logger()->error('MCP server error: @message', [
        '@message' => $e->getMessage(),
      ]);
      throw $e;
    }
  }

}
