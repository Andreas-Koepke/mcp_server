<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Controller;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Lock\LockBackendInterface;
use Drupal\mcp_server\Entity\McpServer;
use Drupal\mcp_server\Exception\McpAuthorizationDeniedException;
use Drupal\mcp_server\McpServerFactory;
use Drupal\mcp_server\Transport\TransportMiddlewareCollector;
use Mcp\Server\Transport\StreamableHttpTransport;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\PsrHttpMessage\HttpFoundationFactoryInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

/**
 * Controller for MCP Server HTTP transport.
 *
 * HTTP endpoint that lets MCP clients interact with Drupal. The
 * mcp_server.handle route serves the default McpServer entity at the base
 * path; mcp_server.handle_server upcasts {mcp_server} from an entity's
 * path property and serves that entity. Route access is per server: the
 * _mcp_server_access requirement checks the served entity's 'use'
 * operation (see McpServerEndpointAccessCheck). Denials and SDK-side
 * authorization failures are rewritten to JSON-RPC by
 * McpExceptionSubscriber.
 */
final class McpServerController extends ControllerBase {

  /**
   * Constructs a new McpServerController object.
   */
  public function __construct(
    private readonly McpServerFactory $serverFactory,
    private readonly EntityTypeManagerInterface $serverEntityTypeManager,
    private readonly ConfigFactoryInterface $serverConfigFactory,
    private readonly HttpFoundationFactoryInterface $httpFoundationFactory,
    private readonly ResponseFactoryInterface $responseFactory,
    private readonly StreamFactoryInterface $streamFactory,
    private readonly LoggerInterface $logger,
    private readonly LockBackendInterface $lock,
    private readonly TransportMiddlewareCollector $middlewareCollector,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('mcp_server.server.factory'),
      $container->get('entity_type.manager'),
      $container->get('config.factory'),
      $container->get('psr7.http_foundation_factory'),
      $container->get('mcp_server.psr17_factory'),
      $container->get('mcp_server.psr17_factory'),
      $container->get('logger.channel.mcp_server'),
      $container->get('lock'),
      $container->get('mcp_server.transport_middleware_collector'),
    );
  }

  /**
   * Handle MCP server HTTP requests.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The HTTP request.
   * @param \Psr\Http\Message\ServerRequestInterface $psrRequest
   *   The PSR-7 HTTP request.
   * @param \Drupal\mcp_server\Entity\McpServer|null $mcp_server
   *   The MCP server entity, upcast from the route's path slug. NULL on the
   *   base-path route, which resolves the default server.
   *
   * @return \Symfony\Component\HttpFoundation\Response|\Psr\Http\Message\ResponseInterface
   *   The HTTP response.
   */
  public function handle(
    Request $request,
    ServerRequestInterface $psrRequest,
    ?McpServer $mcp_server = NULL,
  ): Response|ResponseInterface {
    $mcp_server ??= $this->resolveDefaultServer();

    $this->logger->info('MCP request received for server: @server', [
      '@server' => $mcp_server->id(),
    ]);

    $this->logger->info('User is: @user', [
      '@user' => $this->currentUser()->isAnonymous()
        ? 'anonymous'
        : $this->currentUser()->getAccountName(),
    ]);

    $session_id = $psrRequest->getHeaderLine('Mcp-Session-Id') ?: NULL;
    // Locks are scoped per server entity, matching the per-server session
    // namespace applied by the factory.
    $lock_name = $session_id !== NULL
      ? sprintf(
        'mcp_session:%s:%s',
        $mcp_server->id(),
        hash('sha256', $session_id),
      )
      : NULL;

    if ($lock_name !== NULL && !$this->lock->acquire($lock_name)) {
      $this->lock->wait($lock_name);
      if (!$this->lock->acquire($lock_name)) {
        throw new ServiceUnavailableHttpException(retryAfter: 1, message: 'MCP session lock timeout');
      }
    }

    try {
      // Middleware come from services tagged mcp_server.transport_middleware,
      // letting modules extend the stack. The SDK's default CORS and
      // DNS-rebinding middleware are deliberately not registered: Drupal
      // already owns CORS via cors.config (see McpCorsConfigPass) and Host
      // validation via trusted_host_patterns, so the SDK versions would emit
      // duplicate CORS headers and 403 every non-localhost Host.
      $transport = new StreamableHttpTransport(
        $psrRequest,
        $this->responseFactory,
        $this->streamFactory,
        logger: $this->logger,
        middleware: $this->middlewareCollector->getMiddleware(),
      );

      $psr_response = $this->serverFactory->create($mcp_server)->run($transport);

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
        return $this->httpFoundationFactory
          ->createResponse($psr_response, TRUE);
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
      if ($lock_name !== NULL) {
        $this->lock->release($lock_name);
      }
    }
  }

  /**
   * Resolves the default server entity for the base-path route.
   *
   * The default is named by the mcp_server.settings "default_server" key.
   *
   * @return \Drupal\mcp_server\Entity\McpServer
   *   The enabled default server.
   *
   * @throws \Symfony\Component\HttpKernel\Exception\NotFoundHttpException
   *   When no enabled default server is configured: the base-path endpoint
   *   is unclaimed.
   */
  private function resolveDefaultServer(): McpServer {
    $default_id = $this->serverConfigFactory
      ->get('mcp_server.settings')
      ->get('default_server');
    if (is_string($default_id) && $default_id !== '') {
      $server = $this->serverEntityTypeManager
        ->getStorage('mcp_server')
        ->load($default_id);
      if ($server instanceof McpServer && $server->status()) {
        return $server;
      }
    }

    throw new NotFoundHttpException('No enabled default MCP server is configured.');
  }

}
