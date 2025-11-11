<?php

namespace Drupal\mcp_server\Exception;

/**
 * Exception thrown when authentication is required but not provided.
 */
class AuthenticationRequiredException extends \RuntimeException {

  /**
   * The tool name that requires authentication.
   *
   * @var string
   */
  protected $toolName;

  /**
   * The authentication mode configured.
   *
   * @var string
   */
  protected $authenticationMode;

  /**
   * JSON-RPC error code for authentication required.
   *
   * @see https://github.com/yourusername/yourproject/blob/main/docs/authentication.md
   */
  public const ERROR_CODE = -32001;

  /**
   * Constructs an AuthenticationRequiredException.
   *
   * @param string $tool_name
   *   The name of the tool requiring authentication.
   * @param string $authentication_mode
   *   The authentication mode (e.g., 'required').
   * @param \Throwable|null $previous
   *   The previous throwable for chaining.
   */
  public function __construct(string $tool_name, string $authentication_mode = 'required', ?\Throwable $previous = NULL) {
    $this->toolName = $tool_name;
    $this->authenticationMode = $authentication_mode;

    $message = sprintf(
      'Authentication required for tool "%s" (mode: %s)',
      $tool_name,
      $authentication_mode
    );

    // Use the JSON-RPC error code as the exception code.
    parent::__construct($message, self::ERROR_CODE, $previous);
  }

  /**
   * Gets the tool name.
   *
   * @return string
   *   The tool name.
   */
  public function getToolName(): string {
    return $this->toolName;
  }

  /**
   * Gets the authentication mode.
   *
   * @return string
   *   The authentication mode.
   */
  public function getAuthenticationMode(): string {
    return $this->authenticationMode;
  }

}
