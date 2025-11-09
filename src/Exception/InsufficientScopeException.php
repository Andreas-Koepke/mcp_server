<?php

namespace Drupal\mcp_server\Exception;

/**
 * Exception thrown when OAuth scopes are insufficient for a tool.
 */
class InsufficientScopeException extends \RuntimeException {

  /**
   * Constructs an InsufficientScopeException.
   *
   * @param string $message
   *   The exception message.
   * @param string $toolName
   *   The name of the tool requiring scopes.
   * @param array $requiredScopes
   *   The array of required OAuth scopes.
   * @param array $missingScopes
   *   The array of missing OAuth scopes.
   * @param array $currentScopes
   *   The array of currently granted OAuth scopes.
   * @param int $code
   *   The exception code.
   * @param \Throwable|null $previous
   *   The previous throwable for chaining.
   */
  public function __construct(
    string $message,
    private readonly string $toolName,
    private readonly array $requiredScopes,
    private readonly array $missingScopes,
    private readonly array $currentScopes,
    int $code = 0,
    ?\Throwable $previous = NULL,
  ) {
    parent::__construct($message, $code, $previous);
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
   * Gets the required scopes.
   *
   * @return array
   *   The array of required OAuth scopes.
   */
  public function getRequiredScopes(): array {
    return $this->requiredScopes;
  }

  /**
   * Gets the missing scopes.
   *
   * @return array
   *   The array of missing OAuth scopes.
   */
  public function getMissingScopes(): array {
    return $this->missingScopes;
  }

  /**
   * Gets the current scopes.
   *
   * @return array
   *   The array of currently granted OAuth scopes.
   */
  public function getCurrentScopes(): array {
    return $this->currentScopes;
  }

  /**
   * Gets structured error data for JSON-RPC error responses.
   *
   * @return array
   *   An array containing tool name and scope information.
   */
  public function getErrorData(): array {
    return [
      'tool' => $this->toolName,
      'required_scopes' => $this->requiredScopes,
      'missing_scopes' => $this->missingScopes,
      'current_scopes' => $this->currentScopes,
    ];
  }

}
