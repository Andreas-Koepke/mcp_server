<?php

declare(strict_types=1);

namespace Drupal\mcp_server;

use Mcp\Server;
use Mcp\Server\Session\FileSessionStore;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;

/**
 * Factory for building configured MCP Server instances.
 *
 * This factory creates fully configured MCP Server instances with all necessary
 * tool handlers and settings applied.
 */
final class McpServerFactory {

  /**
   * Constructs an McpServerFactory.
   *
   * @param \Drupal\mcp_server\McpBridgeService $mcpBridge
   *   The MCP bridge service.
   * @param \Psr\Log\LoggerInterface $logger
   *   The logger.
   * @param \Psr\EventDispatcher\EventDispatcherInterface $eventDispatcher
   *   The event dispatcher.
   * @param \Mcp\Server\Session\FileSessionStore $sessionStore
   *   The session store.
   */
  public function __construct(
    private readonly McpBridgeService $mcpBridge,
    private readonly LoggerInterface $logger,
    private readonly EventDispatcherInterface $eventDispatcher,
    private readonly FileSessionStore $sessionStore,
  ) {}

  /**
   * Creates a configured MCP Server instance.
   *
   * @return \Mcp\Server
   *   The configured MCP server.
   */
  public function create(): Server {
    $builder = Server::builder()
      ->setServerInfo('Drupal MCP Server', '1.0.0')
      ->setPaginationLimit(50)
      ->setLogger($this->logger)
      ->setEventDispatcher($this->eventDispatcher)
      ->setSession($this->sessionStore);

    // Register all enabled tools.
    $enabled_tools = $this->mcpBridge->getEnabledTools();
    foreach ($enabled_tools as $tool_data) {
      $builder->addTool(
        handler: function (array $arguments) use ($tool_data) {
          return $this->mcpBridge->executeMcpTool($tool_data['id'], $arguments);
        },
        name: $tool_data['id'],
        description: $tool_data['description'],
        inputSchema: $tool_data['inputSchema'],
      );
    }

    return $builder->build();
  }

}
