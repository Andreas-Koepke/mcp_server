<?php

declare(strict_types=1);

namespace Drupal\mcp_server\PendingRequest;

use Drupal\Core\Config\ImmutableConfig;
use Drupal\Core\Database\Connection;
use Psr\Log\LoggerInterface;

/**
 * Repository for managing pending MCP requests awaiting responses.
 *
 * Coordinates async request/response cycles across PHP-FPM workers using
 * database polling and row-level locking. Handles sampling and elicitation
 * requests that require client interaction.
 */
final class PendingRequestRepository {

  /**
   * Constructs a PendingRequestRepository object.
   *
   * @param \Drupal\Core\Database\Connection $connection
   *   The database connection.
   * @param \Drupal\Core\Config\ImmutableConfig $config
   *   The mcp_server.settings configuration.
   * @param \Psr\Log\LoggerInterface $logger
   *   The logger.
   */
  public function __construct(
    private readonly Connection $connection,
    private readonly ImmutableConfig $config,
    private readonly LoggerInterface $logger,
  ) {}

  /**
   * Creates a pending request record.
   *
   * @param \Drupal\mcp_server\PendingRequest\RequestEnvelope $envelope
   *   The request envelope containing all required data.
   *
   * @return \Drupal\mcp_server\PendingRequest\PendingRequestId
   *   The ID of the created pending request.
   *
   * @throws \Exception
   *   If the insert operation fails.
   */
  public function createPending(RequestEnvelope $envelope): PendingRequestId {
    $id = $this->connection->insert('mcp_pending_request')
      ->fields([
        'correlation_id' => $envelope->correlationId,
        'session_id' => $envelope->sessionId,
        'request_type' => $envelope->type,
        'request_payload' => json_encode($envelope->payload),
        'status' => 'pending',
        'expires_at' => $envelope->expiresAt->getTimestamp(),
      ])
      ->execute();

    return new PendingRequestId((int) $id);
  }

  /**
   * Stores a response for a pending request.
   *
   * Uses SELECT FOR UPDATE to ensure atomic status transition from pending to
   * completed. This prevents race conditions when multiple workers attempt to
   * respond to the same request.
   *
   * @param \Drupal\mcp_server\PendingRequest\PendingRequestId $id
   *   The pending request ID.
   * @param \Drupal\mcp_server\PendingRequest\ResponseEnvelope $response
   *   The response envelope containing the response data.
   *
   * @throws \RuntimeException
   *   If the request is not found or already completed.
   */
  public function storeResponse(
    PendingRequestId $id,
    ResponseEnvelope $response,
  ): void {
    $txn = $this->connection->startTransaction();
    try {
      // Lock row for update to prevent race conditions.
      $request = $this->connection->select('mcp_pending_request', 'r')
        ->fields('r')
        ->condition('id', $id->value())
        ->condition('status', 'pending')
        ->forUpdate()
        ->execute()
        ->fetchAssoc();

      if (!$request) {
        throw new \RuntimeException('Request not found or already completed');
      }

      $this->connection->update('mcp_pending_request')
        ->fields([
          'response_payload' => json_encode($response->payload),
          'status' => 'completed',
        ])
        ->condition('id', $id->value())
        ->execute();
    }
    catch (\Exception $e) {
      $txn->rollBack();
      throw $e;
    }
  }

  /**
   * Polls for a response until deadline or connection aborted.
   *
   * Implements a polling loop with configurable interval, checking for:
   * - Response completion (returns ResponseEnvelope)
   * - Request expiration (returns NULL)
   * - Connection abort (returns NULL)
   * - Deadline exceeded (marks expired and returns NULL)
   *
   * @param \Drupal\mcp_server\PendingRequest\PendingRequestId $id
   *   The pending request ID to await.
   * @param \DateTimeImmutable $deadline
   *   The absolute deadline for waiting.
   * @param callable|null $keepAliveCallback
   *   Optional callback to invoke during polling for keep-alive purposes.
   *   Called before each sleep cycle to allow SSE keep-alive emission.
   *
   * @return \Drupal\mcp_server\PendingRequest\ResponseEnvelope|null
   *   The response envelope if completed, NULL if expired or timed out.
   */
  public function awaitResponse(
    PendingRequestId $id,
    \DateTimeImmutable $deadline,
    ?callable $keepAliveCallback = NULL,
  ): ?ResponseEnvelope {
    $pollInterval = $this->config->get('pending.poll_interval_ms') ?? 300;
    $pollIntervalUs = $pollInterval * 1000;

    while (new \DateTimeImmutable() < $deadline) {
      $row = $this->connection->select('mcp_pending_request', 'r')
        ->fields('r', ['response_payload', 'status'])
        ->condition('id', $id->value())
        ->execute()
        ->fetchAssoc();

      // Guard against missing record.
      if (!$row) {
        return NULL;
      }

      if ($row['status'] === 'completed' && $row['response_payload']) {
        $payload = json_decode($row['response_payload'], TRUE);
        return new ResponseEnvelope($payload);
      }

      if ($row['status'] === 'expired') {
        return NULL;
      }

      // Check if client connection still alive.
      if (connection_aborted()) {
        return NULL;
      }

      // Emit keep-alive if callback provided.
      if ($keepAliveCallback !== NULL) {
        $keepAliveCallback();
      }

      usleep($pollIntervalUs);
    }

    // Timeout reached - mark request as expired.
    $this->connection->update('mcp_pending_request')
      ->fields(['status' => 'expired'])
      ->condition('id', $id->value())
      ->execute();

    return NULL;
  }

  /**
   * Finds a pending request by correlation ID.
   *
   * @param string $correlationId
   *   The correlation ID to search for.
   *
   * @return array
   *   The pending request row as an associative array.
   *
   * @throws \RuntimeException
   *   If no pending request is found with the given correlation ID.
   */
  public function findByCorrelationId(string $correlationId): array {
    $row = $this->connection->select('mcp_pending_request', 'r')
      ->fields('r')
      ->condition('correlation_id', $correlationId)
      ->execute()
      ->fetchAssoc();

    if (!$row) {
      throw new \RuntimeException(
        "No pending request found for correlation ID: {$correlationId}"
      );
    }

    return $row;
  }

  /**
   * Marks all overdue pending requests as expired.
   *
   * Should be called periodically (e.g., via cron) to clean up abandoned
   * requests that exceeded their timeout without receiving a response.
   * Also removes old completed/expired records older than 24 hours.
   *
   * @return int
   *   The number of requests marked as expired.
   */
  public function expireOverdue(): int {
    $now = time();

    // Mark expired pending requests.
    $expired = $this->connection->update('mcp_pending_request')
      ->fields(['status' => 'expired'])
      ->condition('status', 'pending')
      ->condition('expires_at', $now, '<')
      ->execute();

    // Delete old completed/expired records (older than 24 hours).
    $cutoff = $now - 86400;
    $deleted = $this->connection->delete('mcp_pending_request')
      ->condition('status', ['completed', 'expired'], 'IN')
      ->condition('expires_at', $cutoff, '<')
      ->execute();

    if ($deleted > 0) {
      $this->logger->info(
        'Cleaned up @count old pending requests',
        ['@count' => $deleted]
      );
    }

    return $expired;
  }

}
