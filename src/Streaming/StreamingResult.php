<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Streaming;

use Drupal\mcp_server\PendingRequest\PendingRequestId;

/**
 * Value object representing an MCP streaming result.
 *
 * Used to signal that a tool handler requires streaming response handling
 * (SSE) rather than immediate JSON response. Contains metadata needed for
 * the transport layer to initiate and manage the streaming connection.
 */
final readonly class StreamingResult {

  /**
   * Constructs a StreamingResult object.
   *
   * @param string $method
   *   The MCP method to invoke (e.g., 'prompts/get', 'sampling/createMessage').
   * @param array $params
   *   Parameters for the streaming method.
   * @param array $metadata
   *   Additional metadata for transport layer (requestId, expiresAt, etc.).
   */
  public function __construct(
    public string $method,
    public array $params,
    public array $metadata = [],
  ) {}

  /**
   * Converts the streaming result to an array for serialization.
   *
   * @return array
   *   Array representation with streaming flag and metadata.
   */
  public function toArray(): array {
    return [
      '_streaming' => TRUE,
      'method' => $this->method,
      'params' => $this->params,
      '_metadata' => $this->metadata,
    ];
  }

  /**
   * Gets the pending request ID from metadata.
   *
   * @return \Drupal\mcp_server\PendingRequest\PendingRequestId|null
   *   The request ID if present in metadata, NULL otherwise.
   */
  public function getRequestId(): ?PendingRequestId {
    if (!isset($this->metadata['requestId'])) {
      return NULL;
    }
    return new PendingRequestId((int) $this->metadata['requestId']);
  }

  /**
   * Gets the expiry deadline from metadata.
   *
   * @return \DateTimeImmutable|null
   *   The expiry timestamp if present in metadata, NULL otherwise.
   *
   * @throws \Exception
   *   If the date string is invalid.
   */
  public function getExpiresAt(): ?\DateTimeImmutable {
    if (!isset($this->metadata['expiresAt'])) {
      return NULL;
    }
    return new \DateTimeImmutable($this->metadata['expiresAt']);
  }

}
