<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Handler;

use Drupal\Core\Session\AccountProxyInterface;
use Drupal\mcp_server\Event\McpAuthorizeCallEvent;
use Drupal\mcp_server\Event\McpOperationDescriptor;
use Drupal\mcp_server\Exception\McpAuthorizationDeniedException;
use Drupal\mcp_server\Plugin\ToolPluginInterface;
use Drupal\mcp_server\Plugin\ToolPluginManager;
use Drupal\mcp_server\Plugin\ToolRegistration;
use Mcp\Schema\Content\TextContent;
use Mcp\Server\ClientGateway;
use Mcp\Schema\JsonRpc\Error;
use Mcp\Schema\JsonRpc\Request;
use Mcp\Schema\JsonRpc\Response;
use Mcp\Schema\Request\CallToolRequest;
use Mcp\Schema\Result\CallToolResult;
use Mcp\Server\Handler\Request\RequestHandlerInterface;
use Mcp\Server\Session\SessionInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Handles MCP tool call requests with event-based authorization.
 *
 * Dispatches an authorization event before executing any tool,
 * allowing subscribers to deny operations based on custom logic.
 *
 * @implements RequestHandlerInterface<CallToolResult>
 */
final class CustomCallToolHandler implements RequestHandlerInterface {

  /**
   * Constructs a CustomCallToolHandler.
   *
   * @param \Drupal\mcp_server\Plugin\ToolPluginManager $toolManager
   *   The tool plugin manager.
   * @param \Symfony\Contracts\EventDispatcher\EventDispatcherInterface $dispatcher
   *   The event dispatcher.
   * @param \Psr\Log\LoggerInterface $logger
   *   The logger.
   * @param \Drupal\Core\Session\AccountProxyInterface $currentUser
   *   The current user.
   * @param \Symfony\Component\HttpFoundation\RequestStack $requestStack
   *   The request stack.
   */
  public function __construct(
    private readonly ToolPluginManager $toolManager,
    private readonly EventDispatcherInterface $dispatcher,
    private readonly LoggerInterface $logger,
    private readonly AccountProxyInterface $currentUser,
    private readonly RequestStack $requestStack,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function supports(Request $request): bool {
    return $request instanceof CallToolRequest;
  }

  /**
   * {@inheritdoc}
   */
  public function handle(
    Request $request,
    SessionInterface $session,
  ): Response|Error {
    assert($request instanceof CallToolRequest);

    $tool_name = $request->name;
    $arguments = $request->arguments ?? [];
    $gateway = new ClientGateway($session);

    $registration = $this->findRegistration($tool_name);
    if ($registration === NULL) {
      return new Response(
        $request->getId(),
        CallToolResult::error(
          [new TextContent("Tool not found: $tool_name")],
        ),
      );
    }

    $this->authorize($registration);

    try {
      $plugin = $this->toolManager
        ->createInstance($registration->pluginId);
      assert($plugin instanceof ToolPluginInterface);

      $result = $plugin->executeTool(
        $registration,
        $tool_name,
        $arguments,
        $gateway,
      );

      if (!$result instanceof CallToolResult) {
        $result = new CallToolResult($this->formatResult($result));
      }

      return new Response($request->getId(), $result);
    }
    catch (McpAuthorizationDeniedException $e) {
      // Re-throw so the controller can translate to HTTP status.
      throw $e;
    }
    catch (\Throwable $e) {
      $this->logger->error('Tool execution failed', [
        'tool' => $tool_name,
        'message' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
      ]);

      $content = [
        new TextContent(
          'Tool execution failed: ' . $e->getMessage(),
        ),
      ];
      return new Response(
        $request->getId(),
        CallToolResult::error($content),
      );
    }
  }

  /**
   * Finds a registration matching the given MCP tool name.
   */
  private function findRegistration(string $mcp_name): ?ToolRegistration {
    foreach ($this->toolManager->getRegistrations() as $registration) {
      if ($registration->mcpName === $mcp_name) {
        return $registration;
      }
    }
    return NULL;
  }

  /**
   * Dispatches an authorization event and throws on denial.
   *
   * @throws \Drupal\mcp_server\Exception\McpAuthorizationDeniedException
   *   When the operation is denied by an event subscriber.
   */
  private function authorize(ToolRegistration $registration): void {
    $descriptor = new McpOperationDescriptor(
      type: McpAuthorizeCallEvent::OPERATION_TYPE_TOOL,
      name: $registration->mcpName,
      pluginId: $registration->pluginId,
      configEntity: $registration->configEntity,
    );

    // PSR-7 request is not directly available here; pass NULL.
    $event = new McpAuthorizeCallEvent(
      $descriptor,
      $this->currentUser,
    );

    $this->dispatcher->dispatch(
      $event,
      McpAuthorizeCallEvent::EVENT_NAME,
    );

    if ($event->isDenied()) {
      throw new McpAuthorizationDeniedException(
        $event->getReason(),
        $event->getHttpStatus(),
      );
    }
  }

  /**
   * Formats tool result for MCP response.
   *
   * @param mixed $result
   *   The tool execution result.
   *
   * @return array
   *   Formatted content array.
   */
  private function formatResult(mixed $result): array {
    if (is_array($result)) {
      $json = json_encode($result, JSON_PRETTY_PRINT);
      return [new TextContent($json)];
    }

    if (is_string($result)) {
      return [new TextContent($result)];
    }

    if (is_scalar($result)) {
      return [new TextContent((string) $result)];
    }

    return [new TextContent(print_r($result, TRUE))];
  }

}
