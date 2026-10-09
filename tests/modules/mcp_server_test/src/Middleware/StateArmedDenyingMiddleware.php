<?php

declare(strict_types=1);

namespace Drupal\mcp_server_test\Middleware;

use Drupal\Core\State\StateInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Test-only transport middleware that denies tools/call once armed.
 *
 * Inert unless the State key self::STATE_KEY holds 401 or 403. Armed, it
 * does what a real authorization middleware does: it reads the JSON-RPC
 * message ahead of the SDK, and answers a tools/call with its own PSR-7
 * response instead of calling the next handler. Every other method passes
 * through, so the initialize handshake still works on an armed stack.
 */
final class StateArmedDenyingMiddleware implements MiddlewareInterface {

  /**
   * State key holding the HTTP status to deny with, 401 or 403.
   */
  public const STATE_KEY = 'mcp_server_test.deny_http_status';

  /**
   * Constructs a new StateArmedDenyingMiddleware.
   */
  public function __construct(
    private readonly StateInterface $state,
    private readonly ResponseFactoryInterface $responseFactory,
    private readonly StreamFactoryInterface $streamFactory,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface {
    $status = $this->state->get(self::STATE_KEY);
    if ($status !== 401 && $status !== 403) {
      return $handler->handle($request);
    }

    $message = $this->readMessage($request);
    if (($message['method'] ?? NULL) !== 'tools/call') {
      return $handler->handle($request);
    }

    $payload = json_encode([
      'jsonrpc' => '2.0',
      'error' => [
        'code' => $status === 401 ? -32001 : -32002,
        'message' => $status === 401 ? 'Authentication required' : 'Forbidden',
      ],
      'id' => $message['id'] ?? NULL,
    ], JSON_THROW_ON_ERROR);

    return $this->responseFactory->createResponse($status)
      ->withHeader('Content-Type', 'application/json')
      ->withHeader('WWW-Authenticate', $status === 401
        ? 'Bearer realm="mcp_server"'
        : 'Bearer error="insufficient_scope"')
      ->withBody($this->streamFactory->createStream($payload));
  }

  /**
   * Decodes the JSON-RPC message without consuming it for the SDK.
   *
   * The transport has not read the body yet when custom middleware runs.
   * Core's PSR-7 bridge already decoded an application/json body into the
   * parsed body; otherwise read the stream and rewind it so the SDK can read
   * it again.
   *
   * @return array<string, mixed>
   *   The decoded message, or an empty array when it is not a JSON object.
   */
  private function readMessage(ServerRequestInterface $request): array {
    $message = $request->getParsedBody();
    if (!is_array($message)) {
      $body = $request->getBody();
      $message = json_decode((string) $body, TRUE);
      if ($body->isSeekable()) {
        $body->rewind();
      }
    }
    return is_array($message) ? $message : [];
  }

}
