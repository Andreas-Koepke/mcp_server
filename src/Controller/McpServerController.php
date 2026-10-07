<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Drupal\Core\Lock\LockBackendInterface;
use Drupal\mcp_server\Exception\McpAuthorizationDeniedException;
use Drupal\mcp_server\Transport\PassThroughMiddleware;
use Drupal\mcp_server\Transport\SessionLockingStreamableHttpTransport;
use Drupal\mcp_server\Transport\TransportMiddlewareCollector;
use Mcp\Server;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\PsrHttpMessage\HttpFoundationFactoryInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

/**
 * Controller for MCP Server HTTP transport.
 *
 * HTTP endpoint that lets MCP clients interact with Drupal. Route access
 * uses `_permission: 'access mcp server'`. Denials and SDK-side
 * authorization failures are rewritten to JSON-RPC by
 * McpExceptionSubscriber.
 */
final class McpServerController extends ControllerBase {

  /**
   * Constructs a new McpServerController object.
   */
  public function __construct(
    private readonly Server $mcpServer,
    private readonly HttpFoundationFactoryInterface $httpFoundationFactory,
    private readonly ResponseFactoryInterface $responseFactory,
    private readonly StreamFactoryInterface $streamFactory,
    private readonly LoggerInterface $logger,
    private readonly LockBackendInterface $lock,
    private readonly TransportMiddlewareCollector $middlewareCollector,
    private readonly Connection $database,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('mcp_server.server'),
      $container->get('psr7.http_foundation_factory'),
      $container->get('mcp_server.psr17_factory'),
      $container->get('mcp_server.psr17_factory'),
      $container->get('logger.channel.mcp_server'),
      $container->get('lock'),
      $container->get('mcp_server.transport_middleware_collector'),
      $container->get('database'),
    );
  }

  /**
   * Handle MCP server HTTP requests.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The HTTP request.
   * @param \Psr\Http\Message\ServerRequestInterface $psrRequest
   *   The PSR-7 HTTP request.
   *
   * @return \Symfony\Component\HttpFoundation\Response|\Psr\Http\Message\ResponseInterface
   *   The HTTP response.
   */
  public function handle(
    Request $request,
    ServerRequestInterface $psrRequest,
  ): Response|ResponseInterface {
    $this->logger->info('MCP request received');

    $this->logger->info('User is: @user', [
      '@user' => $this->currentUser()->isAnonymous()
        ? 'anonymous'
        : $this->currentUser()->getAccountName(),
    ]);

    $session_id = $psrRequest->getHeaderLine('Mcp-Session-Id') ?: NULL;
    $lock_name = $session_id !== NULL
      ? 'mcp_session:' . hash('sha256', $session_id)
      : NULL;

    if ($lock_name !== NULL && !$this->lock->acquire($lock_name)) {
      $this->lock->wait($lock_name);
      if (!$this->lock->acquire($lock_name)) {
        throw new ServiceUnavailableHttpException(retryAfter: 1, message: 'MCP session lock timeout');
      }
    }

    $release_lock = TRUE;
    try {
      // The SDK's default CORS and DNS-rebinding middleware are deliberately
      // not registered: Drupal already owns CORS via cors.config (see
      // McpCorsConfigPass) and Host validation via trusted_host_patterns.
      // Passing NULL would install them, and passing [] logs a warning on
      // every request, so the pass-through marks the opt-out as intentional.
      // @see https://github.com/modelcontextprotocol/php-sdk/issues/523
      $middleware = $this->middlewareCollector->getMiddleware()
        ?: [new PassThroughMiddleware()];
      $transport = new SessionLockingStreamableHttpTransport(
        $psrRequest,
        $this->responseFactory,
        $this->streamFactory,
        $this->logger,
        $middleware,
        $this->lock,
      );

      $psr_response = $this->mcpServer->run($transport);

      $this->logger->info(
        'Response status: @status, Body length: @length',
        [
          '@status' => $psr_response->getStatusCode(),
          '@length' => $psr_response->getBody()->getSize() ?? 0,
        ],
      );

      $body = $psr_response->getBody();

      // SSE responses are not seekable and must be streamed.
      if (!$body->isSeekable()) {
        $response = $this->httpFoundationFactory
          ->createResponse($psr_response, TRUE);
        if (!$response instanceof StreamedResponse || !$response->getCallback()) {
          throw new \UnexpectedValueException('MCP streaming requires a response callback.');
        }
        $callback = $response->getCallback();
        $response->setCallback(function () use ($callback, $lock_name, $transport): void {
          try {
            // While the stream waits on the client, the client's answer
            // arrives as another request on this session, so the lock is
            // taken per session write instead of held to the end. A tool
            // suspended inside a transaction keeps the lock: its rollback
            // would undo the release.
            if ($lock_name !== NULL && !$this->database->inTransaction()) {
              $transport->lockSessionPerWrite($lock_name);
              $this->lock->release($lock_name);
            }
            $callback();
          }
          finally {
            if ($lock_name !== NULL) {
              $this->lock->release($lock_name);
            }
          }
        });
        // The SDK may suspend inside a tool transaction. Releasing here can
        // both allow concurrent session writes and be undone by its rollback.
        $release_lock = FALSE;
        return $response;
      }

      return $psr_response;
    }
    // Auth denials are routine; let the subscriber handle them without
    // logging at error level.
    catch (McpAuthorizationDeniedException $e) {
      throw $e;
    }
    catch (\Exception $e) {
      $this->logger->error('MCP server HTTP error: @message', [
        '@message' => $e->getMessage(),
      ]);
      throw $e;
    }
    finally {
      if ($release_lock && $lock_name !== NULL) {
        $this->lock->release($lock_name);
      }
    }
  }

}
