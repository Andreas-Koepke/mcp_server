<?php

declare(strict_types=1);

namespace Drupal\mcp_server;

use Drupal\mcp_server\Handler\CustomCallToolHandler;
use Mcp\Server;
use Mcp\Server\Session\FileSessionStore;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;

/**
 * Factory for building configured MCP Server instances.
 *
 * This factory creates fully configured MCP Server instances with custom
 * request handler that intercepts tool calls. Tools are registered for
 * discovery only; execution is handled by CustomCallToolHandler.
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

    // Register custom handler to intercept tool calls.
    $customHandler = new CustomCallToolHandler($this->mcpBridge, $this->logger);
    $builder->addRequestHandler($customHandler);

    // Register tools with dummy handlers for metadata discovery only.
    $enabled_tools = $this->mcpBridge->getEnabledTools();
    foreach ($enabled_tools as $tool_data) {
      $builder->addTool(
        handler: fn() => NULL,
        name: $tool_data['id'],
        description: $tool_data['description'],
        inputSchema: $tool_data['inputSchema'],
      );
    }

    return $builder->build();
  }

}
