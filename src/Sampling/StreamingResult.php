<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Sampling;

use Mcp\Schema\JsonRpc\ResultInterface;

/**
 * Result object for streaming sampling requests via SSE.
 *
 * This result indicates that a sampling request has been initiated and
 * provides metadata for the client to emit via Server-Sent Events. The
 * transport layer will detect this result type and stream it appropriately.
 */
final readonly class StreamingResult implements ResultInterface {

  /**
   * Constructs a StreamingResult object.
   *
   * @param string $method
   *   The MCP method being invoked (e.g., 'sampling/createMessage').
   * @param array $params
   *   The parameters for the sampling request.
   * @param array $metadata
   *   Additional metadata about the request (requestId, expiresAt, etc.).
   */
  public function __construct(
    public string $method,
    public array $params,
    public array $metadata = [],
  ) {}

  /**
   * {@inheritdoc}
   */
  public function jsonSerialize(): array {
    return [
      '_meta' => [
        'streaming' => TRUE,
        'method' => $this->method,
      ] + $this->metadata,
      'params' => $this->params,
    ];
  }

}
