<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Exception;

/**
 * Thrown when an MCP operation is denied by authorization.
 *
 * Nothing in mcp_server catches this exception. Thrown from an SDK
 * RequestEvent listener it lands in the per-message guard of
 * Protocol::doProcessInput(), which logs it and answers JSON-RPC -32603
 * inside an HTTP 200, so it cannot deny a call. The class remains only
 * because mcp_server_oauth 1.0.0-alpha1 still throws it.
 *
 * @deprecated in mcp_server:2.0.0-beta6 and is removed from mcp_server:3.0.0.
 *   Register a PSR-15 middleware tagged mcp_server.transport_middleware and
 *   return the 401 or 403 response from it instead.
 *
 * @see https://www.drupal.org/project/mcp_server/issues/3585933
 */
final class McpAuthorizationDeniedException extends \RuntimeException {

  /**
   * Creates a new McpAuthorizationDeniedException.
   *
   * @param string $message
   *   The denial reason.
   * @param int $httpStatus
   *   HTTP status the thrower intended, 401 or 403 only. Nothing in
   *   mcp_server reads it any more.
   * @param \Throwable|null $previous
   *   The previous exception, if any.
   */
  public function __construct(
    string $message,
    public readonly int $httpStatus = 403,
    ?\Throwable $previous = NULL,
  ) {
    if ($httpStatus !== 401 && $httpStatus !== 403) {
      throw new \InvalidArgumentException(sprintf(
        'McpAuthorizationDeniedException::$httpStatus must be 401 or 403, got %d.',
        $httpStatus,
      ));
    }
    parent::__construct($message, 0, $previous);
  }

}
