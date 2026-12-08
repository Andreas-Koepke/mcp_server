<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\mcp_server\Principal\PrincipalResolverInterface;
use Drupal\mcp_server\Transport\TransportMiddlewareCollector;
use Mcp\Server\Server;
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

/**
 * Controller for MCP Server HTTP transport.
 *
 * HTTP endpoint that lets MCP clients interact with Drupal. Route access
 * uses `_permission: 'access mcp server'`; McpExceptionSubscriber rewrites
 * that denial into a JSON-RPC error response.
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
    private readonly TransportMiddlewareCollector $middlewareCollector,
    private readonly PrincipalResolverInterface $principalResolver,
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
      $container->get('mcp_server.transport_middleware_collector'),
      $container->get('mcp_server.principal_resolver'),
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
        $psrRequest->withAttribute(
          StreamableHttpTransport::PRINCIPAL_ATTRIBUTE,
          $this->principalResolver->resolve($this->currentUser()->getAccount()),
        ),
        $this->responseFactory,
        $this->streamFactory,
        logger: $this->logger,
        middleware: $middleware,
      );

      $psr_response = $this->mcpServer->run($transport);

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
