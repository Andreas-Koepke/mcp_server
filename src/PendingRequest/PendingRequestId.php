<?php

declare(strict_types=1);

namespace Drupal\mcp_server\PendingRequest;

/**
 * Value object representing a pending request identifier.
 */
final readonly class PendingRequestId {

  /**
   * Constructs a PendingRequestId object.
   *
   * @param int $id
   *   The internal database ID.
   */
  public function __construct(
    private int $id,
  ) {}

  /**
   * Gets the internal ID value.
   *
   * @return int
   *   The ID value.
   */
  public function value(): int {
    return $this->id;
  }

}
