<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\mcp_server\Entity\McpServer;
use Drupal\mcp_server\McpServerFactory;
use Drupal\mcp_server\Resolver\ServerResolverInterface;
use Drupal\mcp_server\Transport\TransportMiddlewareCollector;
use Mcp\Server\Transport\Http\Middleware\PassthroughMiddleware;
use Mcp\Server\Transport\StreamableHttpTransport;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\PsrHttpMessage\HttpFoundationFactoryInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Controller for MCP Server HTTP transport.
 *
 * HTTP endpoint that lets MCP clients interact with Drupal. The base path
 * serves whichever server the resolver chain picks; /{id} under it serves
 * that server directly. Route access uses `_permission: 'access mcp
 * server'`; McpExceptionSubscriber rewrites that denial into a JSON-RPC
 * error response.
 */
final class McpServerController extends ControllerBase {

  /**
   * Constructs a new McpServerController object.
   */
  public function __construct(
    private readonly McpServerFactory $serverFactory,
    private readonly ServerResolverInterface $serverResolver,
    private readonly HttpFoundationFactoryInterface $httpFoundationFactory,
    private readonly ResponseFactoryInterface $responseFactory,
    private readonly StreamFactoryInterface $streamFactory,
    private readonly LoggerInterface $logger,
    private readonly TransportMiddlewareCollector $middlewareCollector,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('mcp_server.server.factory'),
      $container->get('mcp_server.server_resolver'),
      $container->get('psr7.http_foundation_factory'),
      $container->get('mcp_server.psr17_factory'),
      $container->get('mcp_server.psr17_factory'),
      $container->get('logger.channel.mcp_server'),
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
   *   The server addressed by path, or NULL on the base path.
   *
   * @return \Symfony\Component\HttpFoundation\Response|\Psr\Http\Message\ResponseInterface
   *   The HTTP response.
   *
   * @throws \Symfony\Component\HttpKernel\Exception\NotFoundHttpException
   *   When the addressed server is disabled or nothing resolves at the base
   *   path.
   */
  public function handle(
    Request $request,
    ServerRequestInterface $psrRequest,
    ?McpServer $mcp_server = NULL,
  ): Response|ResponseInterface {
    $server = $mcp_server ?? $this->serverResolver->resolve();
    if (!$server instanceof McpServer || !$server->status()) {
      throw new NotFoundHttpException('No MCP server answers at this path.');
    }

    $this->logger->info('MCP request received for server @server', [
      '@server' => $server->id(),
    ]);

    $this->logger->info('User is: @user', [
      '@user' => $this->currentUser()->isAnonymous()
        ? 'anonymous'
        : $this->currentUser()->getAccountName(),
    ]);

    try {
      // The SDK's default CORS and DNS-rebinding middleware are deliberately
      // not registered: Drupal already owns CORS via cors.config (see
      // McpCorsConfigPass) and Host validation via trusted_host_patterns.
      // Passing NULL would install them, and passing [] logs a warning on
      // every request, so the pass-through marks the opt-out as intentional.
      // @see https://github.com/modelcontextprotocol/php-sdk/issues/523
      $middleware = $this->middlewareCollector->getMiddleware()
        ?: [new PassthroughMiddleware()];
      $transport = new StreamableHttpTransport(
        $psrRequest,
        $this->responseFactory,
        $this->streamFactory,
        logger: $this->logger,
        middleware: $middleware,
      );

      $psr_response = $this->serverFactory->create($server)->run($transport);

      $this->logger->info(
        'Response status: @status, Body length: @length',
        [
          '@status' => $psr_response->getStatusCode(),
          '@length' => $psr_response->getBody()->getSize() ?? 0,
        ],
      );

      // SSE responses are not seekable and must be streamed.
      if (!$psr_response->getBody()->isSeekable()) {
        return $this->httpFoundationFactory->createResponse($psr_response, TRUE);
      }

      return $psr_response;
    }
    catch (\Exception $e) {
      $this->logger->error('MCP server HTTP error: @message', [
        '@message' => $e->getMessage(),
      ]);
      throw $e;
    }
  }

}
