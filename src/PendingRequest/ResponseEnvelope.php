<?php

declare(strict_types=1);

namespace Drupal\mcp_server\PendingRequest;

/**
 * Value object representing a response envelope.
 */
final readonly class ResponseEnvelope {

  /**
   * Constructs a ResponseEnvelope object.
   *
   * @param array $payload
   *   JSON-serializable response data.
   */
  public function __construct(
    public array $payload,
  ) {}

}
