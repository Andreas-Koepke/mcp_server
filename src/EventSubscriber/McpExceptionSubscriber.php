<?php

declare(strict_types=1);

namespace Drupal\mcp_server\EventSubscriber;

use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\mcp_server\Routing\McpRouteSubscriber;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Rewrites MCP endpoint authorization failures as JSON-RPC responses.
 *
 * MCP clients cannot parse Drupal's HTML access-denied page; they need a
 * JSON-RPC error body with the right HTTP status and WWW-Authenticate
 * header. This subscriber handles one throwable on the MCP routes:
 * AccessDeniedHttpException, raised when the route's `_permission: 'access
 * mcp server'` requirement denies the request.
 *
 * Anonymous denials become HTTP 401 + JSON-RPC -32001; authenticated
 * denials become HTTP 403 + JSON-RPC -32002. Codes match
 * mcp_server_oauth's AuthenticationErrorSubscriber so the two modules
 * agree on the contract.
 *
 * Per-tool authorization denials never reach this subscriber: a PSR-15
 * transport middleware (a service tagged `mcp_server.transport_middleware`)
 * answers them with its own PSR-7 response, which never enters the kernel
 * exception path.
 */
final class McpExceptionSubscriber implements EventSubscriberInterface {

  /**
   * Constructs a new McpExceptionSubscriber.
   */
  public function __construct(
    private readonly AccountInterface $currentUser,
    private readonly RouteMatchInterface $routeMatch,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    // Priority 80 runs before core's AuthenticationSubscriber (75), so
    // we see the original AccessDeniedHttpException, not the
    // UnauthorizedHttpException it swaps in for challenge-providing auth
    // providers (basic_auth, etc.).
    return [
      KernelEvents::EXCEPTION => ['onException', 80],
    ];
  }

  /**
   * Converts MCP endpoint access denials into JSON-RPC responses.
   */
  public function onException(ExceptionEvent $event): void {
    if (!in_array($this->routeMatch->getRouteName(), McpRouteSubscriber::ROUTES, TRUE)) {
      return;
    }

    $request = $event->getRequest();
    $throwable = $event->getThrowable();
    if ($throwable instanceof AccessDeniedHttpException) {
      $anonymous = $this->currentUser->isAnonymous();
      $event->setResponse($this->buildResponse(
        $request,
        $anonymous ? 401 : 403,
        $anonymous ? 'Authentication required' : 'Forbidden',
      ));
    }
  }

  /**
   * Builds a JSON-RPC error response with status-appropriate auth headers.
   */
  private function buildResponse(Request $request, int $status, string $message): JsonResponse {
    $request_data = json_decode($request->getContent(), TRUE);
    $request_id = is_array($request_data) ? ($request_data['id'] ?? NULL) : NULL;

    // -32001 / -32002 match mcp_server_oauth's AuthenticationErrorSubscriber.
    $error_code = $status === 401 ? -32001 : -32002;
    $response = new JsonResponse([
      'jsonrpc' => '2.0',
      'error' => [
        'code' => $error_code,
        'message' => $message,
      ],
      'id' => $request_id,
    ], $status);

    if ($status === 401) {
      $response->headers->set('WWW-Authenticate', 'Bearer realm="mcp_server"');
    }
    elseif ($status === 403) {
      $response->headers->set('WWW-Authenticate', 'Bearer error="insufficient_scope"');
    }

    return $response;
  }

}
