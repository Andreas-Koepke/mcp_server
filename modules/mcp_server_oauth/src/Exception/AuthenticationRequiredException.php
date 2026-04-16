<?php

declare(strict_types=1);

namespace Drupal\mcp_server_oauth\Exception;

/**
 * Exception thrown when authentication is required but not provided.
 */
final class AuthenticationRequiredException extends \RuntimeException {

  /**
   * JSON-RPC error code for authentication required.
   */
  public const ERROR_CODE = -32001;

  /**
   * Constructs an AuthenticationRequiredException.
   *
   * @param string $toolName
   *   The name of the tool requiring authentication.
   * @param string $authenticationMode
   *   The authentication mode (e.g., 'required').
   * @param \Throwable|null $previous
   *   The previous throwable for chaining.
   */
  public function __construct(
    public readonly string $toolName,
    public readonly string $authenticationMode = 'required',
    ?\Throwable $previous = NULL,
  ) {
    $message = sprintf(
      'Authentication required for tool "%s" (mode: %s)',
      $toolName,
      $authenticationMode,
    );

    parent::__construct($message, self::ERROR_CODE, $previous);
  }

}
