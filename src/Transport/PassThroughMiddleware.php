<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Transport;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Keeps the transport middleware list from being empty.
 *
 * Drupal already handles CORS and the Host header, so mcp_server tags none of
 * the SDK's edge middleware. StreamableHttpTransport treats an empty list as
 * a likely mistake and logs a warning on every request. php-sdk maintainers
 * suggested a pass-through middleware as the explicit opt-out.
 *
 * mcp/sdk 0.9 ships its own PassthroughMiddleware, which replaces this class
 * once 0.9 is the minimum.
 *
 * @internal
 *
 * @see https://github.com/modelcontextprotocol/php-sdk/issues/523
 */
final class PassThroughMiddleware implements MiddlewareInterface {

  /**
   * {@inheritdoc}
   */
  public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface {
    return $handler->handle($request);
  }

}
