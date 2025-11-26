<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\mcp_server\Exception\AuthenticationRequiredException;
use Drupal\mcp_server\Exception\InsufficientScopeException;
use Drupal\mcp_server\PendingRequest\PendingRequestId;
use Drupal\mcp_server\PendingRequest\PendingRequestRepository;
use Drupal\mcp_server\PendingRequest\ResponseEnvelope;
use Drupal\mcp_server\Session\DbSessionManager;
use Drupal\mcp_server\Session\SessionContext;
use Drupal\mcp_server\Session\SessionValidationException;
use Drupal\mcp_server\Streaming\StreamingResponseEmitter;
use Mcp\Server;
use Mcp\Server\Transport\StreamableHttpTransport;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\PsrHttpMessage\HttpFoundationFactoryInterface;
use Symfony\Bridge\PsrHttpMessage\HttpMessageFactoryInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controller for MCP Server HTTP transport.
 *
 * Provides an HTTP endpoint for MCP server, allowing AI assistants to interact
 * with Drupal via HTTP requests.
 */
final class McpServerController extends ControllerBase {

  /**
   * Constructs a new McpServerController object.
   */
  public function __construct(
    private readonly Server $mcpServer,
    private readonly HttpMessageFactoryInterface $httpMessageFactory,
    private readonly HttpFoundationFactoryInterface $httpFoundationFactory,
    private readonly ResponseFactoryInterface $responseFactory,
    private readonly StreamFactoryInterface $streamFactory,
    private readonly LoggerInterface $logger,
    private readonly PendingRequestRepository $repository,
    private readonly StreamingResponseEmitter $emitter,
    private readonly DbSessionManager $sessionManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('mcp_server.server'),
      $container->get('psr7.http_message_factory'),
      $container->get('psr7.http_foundation_factory'),
      $container->get('mcp_server.psr17_factory'),
      $container->get('mcp_server.psr17_factory'),
      $container->get('logger.channel.mcp_server'),
      $container->get('mcp_server.pending_request_repository'),
      $container->get('mcp_server.streaming_response_emitter'),
      $container->get('mcp_server.db_session_manager'),
    );
  }

  /**
   * Handle MCP server HTTP requests.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The HTTP request.
   *
   * @return \Symfony\Component\HttpFoundation\Response
   *   The HTTP response.
   */
  public function handle(Request $request): Response {
    $this->logger->info('MCP request received');

    $this->logger->info('User is: @user', [
      '@user' => $this->currentUser()->isAnonymous() ? 'anonymous' : $this->currentUser()->getAccountName(),
    ]);

    try {
      $psrRequest = $this->httpMessageFactory->createRequest($request);
      $body = json_decode($psrRequest->getBody()->getContents(), TRUE);

      // Rewind the stream so it can be read again later if needed.
      $psrRequest->getBody()->rewind();

      // Branch on request type: client responses vs standard MCP requests.
      if ($this->isResponse($body)) {
        return $this->handleClientResponse($body, $psrRequest);
      }

      // Standard MCP request (tool call, resource access, etc.).
      $transport = new StreamableHttpTransport(
        $psrRequest,
        $this->responseFactory,
        $this->streamFactory,
        logger: $this->logger,
      );

      $psr_response = $this->mcpServer->run($transport);

      // Log response status and body length.
      $this->logger->info('Response status: @status, Body length: @length', [
        '@status' => $psr_response->getStatusCode(),
        '@length' => $psr_response->getBody()->getSize(),
      ]);

      // Check if the response contains an authentication error.
      // The MCP Server library catches exceptions from tool handlers and
      // converts them to JSON-RPC INTERNAL_ERROR (-32603). We detect our
      // custom error types by checking for special markers in the message.
      $body = $psr_response->getBody();
      $response_body = (string) $body;
      $json_response = json_decode($response_body, TRUE);

      // Rewind the stream so it can be read again later.
      $body->rewind();

      // Check if response contains streaming result.
      if ($this->isStreamingResult($json_response)) {
        return $this->handleStreamingResponse($json_response);
      }

      if (isset($json_response['error']) && is_array($json_response['error'])) {
        $error_message = $json_response['error']['message'] ?? '';

        // Check for authentication error marker.
        if (str_contains($error_message, '[AUTH_REQUIRED]')) {
          $this->logger->info('Converting MCP authentication error to HTTP 401');

          // Extract request ID and data from the error response.
          $request_id = $json_response['id'] ?? NULL;
          $error_data = $json_response['error']['data'] ?? [];

          $response = new JsonResponse([
            'jsonrpc' => '2.0',
            'error' => [
              'code' => -32001,
              'message' => 'Authentication required',
              'data' => $error_data,
            ],
            'id' => $request_id,
          ], 401);

          $response->headers->set('WWW-Authenticate', 'Bearer realm="mcp_server"');
          return $response;
        }

        // Check for insufficient scope error marker.
        if (str_contains($error_message, '[INSUFFICIENT_SCOPE]')) {
          $this->logger->info('Converting MCP scope error to HTTP 403');

          // Extract request ID and data from the error response.
          $request_id = $json_response['id'] ?? NULL;
          $error_data = $json_response['error']['data'] ?? [];

          $response = new JsonResponse([
            'jsonrpc' => '2.0',
            'error' => [
              'code' => -32003,
              'message' => 'Insufficient OAuth scopes',
              'data' => $error_data,
            ],
            'id' => $request_id,
          ], 403);

          $response->headers->set('WWW-Authenticate', 'Bearer error="insufficient_scope"');
          return $response;
        }
      }

      return $this->httpFoundationFactory->createResponse($psr_response);
    }
    catch (AuthenticationRequiredException $e) {
      // Authentication required for tool execution.
      // Error code -32001: Authentication required (PRD 1).
      // Error code -32002: Reserved for authorization failures (PRD 2).
      $this->logger->info('Authentication required for tool @tool', [
        '@tool' => $e->getToolName(),
      ]);

      // Extract request ID from request if available.
      $request_data = json_decode($request->getContent(), TRUE);
      $request_id = $request_data['id'] ?? NULL;

      $response = new JsonResponse([
        'jsonrpc' => '2.0',
        'error' => [
          'code' => -32001,
          'message' => 'Authentication required',
          'data' => [
            'tool' => $e->getToolName(),
            'authentication_mode' => $e->getAuthenticationMode(),
          ],
        ],
        'id' => $request_id,
      ], 401);

      $response->headers->set('WWW-Authenticate', 'Bearer realm="mcp_server"');

      return $response;
    }
    catch (InsufficientScopeException $e) {
      // Insufficient OAuth scopes for tool execution.
      // Error code -32003: Insufficient scope (PRD 2).
      $this->logger->info('Insufficient scopes for tool @tool', [
        '@tool' => $e->getErrorData()['tool'] ?? '',
      ]);

      // Extract request ID from request if available.
      $request_data = json_decode($request->getContent(), TRUE);
      $request_id = $request_data['id'] ?? NULL;

      $response = new JsonResponse([
        'jsonrpc' => '2.0',
        'error' => [
          'code' => -32003,
          'message' => 'Insufficient OAuth scopes',
          'data' => $e->getErrorData(),
        ],
        'id' => $request_id,
      ], 403);

      $response->headers->set(
        'WWW-Authenticate',
        'Bearer error="insufficient_scope"'
      );

      return $response;
    }
    catch (\Exception $e) {
      $this->logger->error('MCP server HTTP error: @message', [
        '@message' => $e->getMessage(),
      ]);
      throw $e;
    }
  }

  /**
   * Checks if the response contains a streaming result.
   *
   * @param array|null $data
   *   The decoded JSON response data.
   *
   * @return bool
   *   TRUE if this is a streaming result, FALSE otherwise.
   */
  private function isStreamingResult(?array $data): bool {
    return isset($data['result']['_streaming'])
      && $data['result']['_streaming'] === TRUE
      && isset($data['result']['_metadata']['requestId']);
  }

  /**
   * Handles a streaming response using Server-Sent Events (SSE).
   *
   * Creates a StreamedResponse that polls the pending request repository for
   * completion while maintaining connection health via keep-alive comments.
   * Logs correlation IDs for observability.
   *
   * @param array $data
   *   The decoded JSON response containing streaming metadata.
   *
   * @return \Symfony\Component\HttpFoundation\StreamedResponse
   *   The SSE streaming response.
   */
  private function handleStreamingResponse(array $data): StreamedResponse {
    $metadata = $data['result']['_metadata'];
    $requestId = new PendingRequestId((int) $metadata['requestId']);
    $correlationId = $data['result']['params']['correlationId'] ?? 'unknown';
    $expiresAt = new \DateTimeImmutable($metadata['expiresAt']);

    $this->logger->info('Starting SSE stream for correlation @id', [
      '@id' => $correlationId,
    ]);

    $response = new StreamedResponse();
    $response->headers->set('Content-Type', 'text/event-stream');
    $response->headers->set('Cache-Control', 'no-cache');
    $response->headers->set('X-Accel-Buffering', 'no');

    $response->setCallback(function () use ($requestId, $expiresAt, $correlationId, $data) {
      // Emit initial request event.
      $this->emitter->emitEvent('request', $data['result']['params']);

      // Poll for response with keep-alive callback.
      $responseEnvelope = $this->repository->awaitResponse(
        $requestId,
        $expiresAt,
        fn() => $this->emitter->emitKeepAlive()
      );

      if ($responseEnvelope === NULL) {
        // Timeout occurred.
        $this->emitter->emitEvent('error', [
          'code' => -32002,
          'message' => 'Request timed out',
          'data' => ['correlationId' => $correlationId],
        ]);
        $this->logger->warning('SSE stream timed out for correlation @id', [
          '@id' => $correlationId,
        ]);
      }
      else {
        // Success - emit response.
        $this->emitter->emitEvent('response', $responseEnvelope->payload);
        $this->logger->info('SSE stream completed for correlation @id', [
          '@id' => $correlationId,
        ]);
      }

      // Emit final completion event.
      $this->emitter->emitEvent('done', ['status' => 'completed']);
    });

    return $response;
  }

  /**
   * Checks if the request body is a client response (not a method request).
   *
   * Responses have result/error but no method key, distinguishing them from
   * standard JSON-RPC method calls.
   *
   * @param array|null $body
   *   The decoded JSON request body.
   *
   * @return bool
   *   TRUE if this is a response, FALSE otherwise.
   */
  private function isResponse(?array $body): bool {
    if ($body === NULL) {
      return FALSE;
    }
    return (isset($body['result']) || isset($body['error']))
      && !isset($body['method']);
  }

  /**
   * Handles client response submissions for async request/response flows.
   *
   * Validates the response against session context, verifies the pending
   * request exists and is still valid, then persists the response for the
   * waiting SSE stream to consume.
   *
   * Security validations:
   * - Correlation ID must exist
   * - Session must be valid (database session validation)
   * - Session ID must match pending request (prevents cross-session injection)
   * - Request must still be in pending status (prevents duplicate responses)
   *
   * @param array $body
   *   The decoded JSON response body.
   * @param \Psr\Http\Message\ServerRequestInterface $psrRequest
   *   The PSR-7 request for session extraction.
   *
   * @return \Symfony\Component\HttpFoundation\Response
   *   JSON-RPC error response or HTTP 202 Accepted on success.
   */
  private function handleClientResponse(
    array $body,
    ServerRequestInterface $psrRequest,
  ): Response {
    // Extract correlation ID.
    $correlationId = $body['id'] ?? NULL;
    if ($correlationId === NULL) {
      return $this->jsonRpcError(-32600, 'Missing correlation ID', 400);
    }

    // Validate session and extract context.
    try {
      $session = $this->getSession($psrRequest);
    }
    catch (SessionValidationException $e) {
      $this->logger->warning(
        'Response rejected: invalid session for correlation @id',
        ['@id' => $correlationId]
      );
      return $this->jsonRpcError(-32001, 'Invalid session', 401);
    }

    // Look up pending request.
    try {
      $pendingRequest = $this->repository->findByCorrelationId($correlationId);
    }
    catch (\RuntimeException $e) {
      $this->logger->warning(
        'Response rejected: unknown correlation @id',
        ['@id' => $correlationId]
      );
      return $this->jsonRpcError(-32004, 'Unknown correlation ID', 404);
    }

    // Validate session isolation using constant-time comparison.
    if (!hash_equals($pendingRequest['session_id'], $session->sessionId)) {
      $this->logger->error(
        'Response injection attempt: session ID mismatch for correlation @id',
        [
          '@id' => $correlationId,
          '@expected_session_id' => $pendingRequest['session_id'],
          '@actual_session_id' => $session->sessionId,
        ]
      );
      return $this->jsonRpcError(-32005, 'Session mismatch', 403);
    }

    // Validate request is still pending.
    if ($pendingRequest['status'] !== 'pending') {
      $this->logger->info(
        'Response rejected: request already @status for correlation @id',
        [
          '@status' => $pendingRequest['status'],
          '@id' => $correlationId,
        ]
      );
      return $this->jsonRpcError(
        -32006,
        "Request already {$pendingRequest['status']}",
        409
      );
    }

    // Store response.
    try {
      $requestId = new PendingRequestId((int) $pendingRequest['id']);
      $responseEnvelope = new ResponseEnvelope(
        $body['result'] ?? $body['error']
      );
      $this->repository->storeResponse($requestId, $responseEnvelope);

      $this->logger->info('Response accepted for correlation @id', [
        '@id' => $correlationId,
      ]);

      return new JsonResponse(
        ['status' => 'accepted', 'correlationId' => $correlationId],
        202
      );
    }
    catch (\Exception $e) {
      $this->logger->error(
        'Failed to store response for correlation @id: @error',
        [
          '@id' => $correlationId,
          '@error' => $e->getMessage(),
        ]
      );
      return $this->jsonRpcError(-32603, 'Internal error storing response', 500);
    }
  }

  /**
   * Extracts and validates session context from PSR-7 request.
   *
   * Extracts the session ID from the Authorization header and validates it
   * using the session manager.
   *
   * @param \Psr\Http\Message\ServerRequestInterface $request
   *   The PSR-7 request.
   *
   * @return \Drupal\mcp_server\Session\SessionContext
   *   The validated session context.
   *
   * @throws \Drupal\mcp_server\Session\SessionValidationException
   *   If the session is invalid or missing.
   */
  private function getSession(ServerRequestInterface $request): SessionContext {
    $authHeaders = $request->getHeader('Authorization');
    if (empty($authHeaders)) {
      throw new SessionValidationException('Missing Authorization header', 401);
    }

    $authHeader = $authHeaders[0];
    if (!str_starts_with($authHeader, 'Bearer ')) {
      throw new SessionValidationException('Invalid Authorization header format', 401);
    }

    $sessionId = substr($authHeader, 7);
    return $this->sessionManager->validateSession($sessionId);
  }

  /**
   * Creates a JSON-RPC error response.
   *
   * @param int $code
   *   The JSON-RPC error code.
   * @param string $message
   *   The error message.
   * @param int $httpStatus
   *   The HTTP status code.
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   *   The JSON-RPC error response.
   */
  private function jsonRpcError(
    int $code,
    string $message,
    int $httpStatus,
  ): JsonResponse {
    return new JsonResponse(
      [
        'jsonrpc' => '2.0',
        'error' => [
          'code' => $code,
          'message' => $message,
        ],
        'id' => NULL,
      ],
      $httpStatus
    );
  }

}
