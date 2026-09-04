<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Drush\Commands;

use Drupal\mcp_server\Exception\McpAuthorizationDeniedException;
use Drupal\mcp_server\McpServerFactory;
use Drush\Attributes as CLI;
use Drush\Commands\AutowireTrait;
use Drush\Commands\DrushCommands;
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
   *
   * Drush instantiates command classes while discovering commands. Injecting
   * the built mcp_server.server would therefore construct a full Server on
   * every Drush invocation, instantiating every tool plugin, loading the
   * prompt config entities and running four plugin managers, and it can
   * resolve circularly when a tool plugin re-enters command discovery.
   * Injecting the factory defers the build to server().
   */
  public function __construct(
    #[Autowire(service: 'mcp_server.server.factory')]
    private readonly McpServerFactory $serverFactory,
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

      // Hand the transport duplicates of the standard streams: Server::run()
      // closes the transport streams in its finally block, and handing it
      // the process-global STDIN/STDOUT constants leaves STDOUT closed (the
      // descriptor itself, beyond recovery via php://stdout) by the time the
      // authorization-denied handler below writes to it. The php:// wrappers
      // reference duplicate file descriptors per the PHP manual, so the SDK
      // closing them leaves the constants usable.
      $stdin = fopen('php://stdin', 'r') ?: STDIN;
      $stdout = fopen('php://stdout', 'w') ?: STDOUT;
      $transport = new StdioTransport($stdin, $stdout);
      $this->serverFactory->create()->run($transport);

      $this->logger()->info('MCP server stopped.');
    }
    catch (McpAuthorizationDeniedException $e) {
      // Match the HTTP path (McpExceptionSubscriber) and the exception's
      // documented contract: 401 maps to -32001, 403 maps to -32002.
      $error_code = $e->httpStatus === 401 ? -32001 : -32002;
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

      // Report the denial as JSON-RPC and end the session cleanly. The
      // request id is not recoverable at this level, so NULL is the JSON-RPC
      // fallback for an undetectable id. Rethrowing would only feed the MCP
      // client a Drush backtrace on top of the error frame. The is_resource
      // guard covers the degraded fopen-fallback path above, where the
      // transport received the real STDOUT and the SDK closed it.
      if (is_resource(STDOUT)) {
        fwrite(STDOUT, $error_response . "\n");
      }
    }
    catch (\Exception $e) {
      $this->logger()->error('MCP server error: @message', [
        '@message' => $e->getMessage(),
      ]);
      throw $e;
    }
  }

}
