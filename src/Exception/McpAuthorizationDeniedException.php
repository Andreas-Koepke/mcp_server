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
   *   The HTTP status code for the denial response.
   * @param \Throwable|null $previous
   *   The previous exception, if any.
   */
  public function __construct(
    string $message,
    public readonly int $httpStatus = 403,
    ?\Throwable $previous = NULL,
  ) {
    parent::__construct($message, 0, $previous);
  }

}
