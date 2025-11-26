<?php

declare(strict_types=1);

namespace Drupal\mcp_server\PendingRequest;

/**
 * Value object representing a pending request envelope.
 */
final readonly class RequestEnvelope {

  /**
   * Constructs a RequestEnvelope object.
   *
   * @param string $correlationId
   *   UUID correlating request and response.
   * @param string $sessionId
   *   Session ID for request isolation.
   * @param string $type
   *   Request type: 'sampling' or 'elicitation'.
   * @param array $payload
   *   JSON-serializable request parameters.
   * @param \DateTimeImmutable $expiresAt
   *   Timestamp when this request expires.
   */
  public function __construct(
    public string $correlationId,
    public string $sessionId,
    public string $type,
    public array $payload,
    public \DateTimeImmutable $expiresAt,
  ) {}

}
