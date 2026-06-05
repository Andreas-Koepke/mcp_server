<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Exception;

/**
 * Thrown when an MCP operation is denied by authorization.
 */
final class McpAuthorizationDeniedException extends \RuntimeException {

  /**
   * Creates a new McpAuthorizationDeniedException.
   *
   * @param string $message
   *   The denial reason.
   * @param int $httpStatus
   *   HTTP status for the denial — 401 or 403 only. McpExceptionSubscriber
   *   maps these to JSON-RPC -32001 / -32002.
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
