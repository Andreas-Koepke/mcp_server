<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Lock\LockBackendInterface;
use Drupal\mcp_server\Exception\McpAuthorizationDeniedException;
use Mcp\Server;
use Mcp\Server\Transport\Http\Middleware\ProtocolVersionMiddleware;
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

    try {
      // The SDK's default middleware stack adds CORS and DNS-rebinding
      // protection, but Drupal already owns both: CORS via the container's
      // cors.config (see McpCorsConfigPass) and Host validation via
      // trusted_host_patterns. Installing the SDK versions would emit
      // duplicate CORS headers and reject every non-localhost Host with a
      // 403. Keep only the MCP protocol-version validation, which has no
      // Drupal equivalent.
      $transport = new StreamableHttpTransport(
        $psrRequest,
        $this->responseFactory,
        $this->streamFactory,
        logger: $this->logger,
        middleware: [new ProtocolVersionMiddleware()],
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

}
