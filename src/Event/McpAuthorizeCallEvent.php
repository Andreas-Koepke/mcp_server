<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Event;

use Drupal\Core\Session\AccountInterface;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Event dispatched before an MCP operation executes.
 *
 * Subscribers may deny the operation by calling deny().
 * Once denied, the decision is immutable.
 */
final class McpAuthorizeCallEvent extends Event {

  const EVENT_NAME = 'mcp_server.authorize_call';
  const OPERATION_TYPE_TOOL = 'tool';
  const OPERATION_TYPE_RESOURCE = 'resource';
  const OPERATION_TYPE_PROMPT = 'prompt';

  /**
   * Whether the operation has been denied.
   */
  private bool $denied = FALSE;

  /**
   * The reason for denial.
   */
  private string $reason = '';

  /**
   * The HTTP status code for the denial response.
   */
  private int $httpStatus = 403;

  /**
   * Creates a new McpAuthorizeCallEvent.
   *
   * @param \Drupal\mcp_server\Event\McpOperationDescriptor $operation
   *   The operation descriptor.
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The account performing the operation.
   * @param \Psr\Http\Message\ServerRequestInterface|null $request
   *   The PSR-7 request, if available.
   */
  public function __construct(
    public readonly McpOperationDescriptor $operation,
    public readonly AccountInterface $account,
    public readonly ?ServerRequestInterface $request = NULL,
  ) {}

  /**
   * Denies the operation.
   *
   * Denial is immutable. Once denied, subsequent calls are
   * no-ops. There is no 'allow' API.
   *
   * @param string $reason
   *   The reason for denial.
   * @param int $http_status
   *   The HTTP status code for the denial response.
   */
  public function deny(string $reason, int $http_status = 403): void {
    if ($this->denied) {
      return;
    }
    $this->denied = TRUE;
    $this->reason = $reason;
    $this->httpStatus = $http_status;
  }

  /**
   * Checks whether the operation has been denied.
   */
  public function isDenied(): bool {
    return $this->denied;
  }

  /**
   * Gets the reason for denial.
   */
  public function getReason(): string {
    return $this->reason;
  }

  /**
   * Gets the HTTP status code for the denial response.
   */
  public function getHttpStatus(): int {
    return $this->httpStatus;
  }

}
