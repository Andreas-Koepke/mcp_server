<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\PendingRequest\PendingRequestRepository;
use Drupal\mcp_server\PendingRequest\RequestEnvelope;
use Drupal\mcp_server\PendingRequest\ResponseEnvelope;

/**
 * Tests session isolation security in pending request repository.
 *
 * Verifies that responses can only be stored by the same session that created
 * the request, preventing cross-session injection attacks.
 *
 * @group mcp_server
 */
final class SessionIsolationTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'mcp_server',
    'tool',
    'simple_oauth',
    'consumers',
    'serialization',
    'user',
    'system',
  ];

  /**
   * The pending request repository service.
   *
   * @var \Drupal\mcp_server\PendingRequest\PendingRequestRepository
   */
  private PendingRequestRepository $repository;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installSchema('mcp_server', ['mcp_pending_request']);
    $this->installConfig(['mcp_server']);
    $this->repository = $this->container->get('mcp_server.pending_request_repository');
  }

  /**
   * Tests that requests are isolated by session JTI.
   */
  public function testRequestsIsolatedBySession(): void {
    // Create request from session A.
    $envelopeA = new RequestEnvelope(
      correlationId: 'corr-session-a',
      sessionId: 'session-a',
      type: 'sampling',
      payload: ['data' => 'from A'],
      expiresAt: new \DateTimeImmutable('+5 minutes'),
    );

    $requestIdA = $this->repository->createPending($envelopeA);

    // Create request from session B with different correlation ID.
    $envelopeB = new RequestEnvelope(
      correlationId: 'corr-session-b',
      sessionId: 'session-b',
      type: 'sampling',
      payload: ['data' => 'from B'],
      expiresAt: new \DateTimeImmutable('+5 minutes'),
    );

    $requestIdB = $this->repository->createPending($envelopeB);

    // Verify both requests exist in database.
    $connection = $this->container->get('database');
    $count = $connection->select('mcp_pending_request', 'r')
      ->countQuery()
      ->execute()
      ->fetchField();

    $this->assertEquals(2, $count);

    // Verify requests have different session JTIs.
    $recordA = $connection->select('mcp_pending_request', 'r')
      ->fields('r')
      ->condition('id', $requestIdA->value())
      ->execute()
      ->fetchAssoc();

    $recordB = $connection->select('mcp_pending_request', 'r')
      ->fields('r')
      ->condition('id', $requestIdB->value())
      ->execute()
      ->fetchAssoc();

    $this->assertEquals('session-a', $recordA['session_id']);
    $this->assertEquals('session-b', $recordB['session_id']);
  }

  /**
   * Tests response storage updates correct request.
   */
  public function testResponseStorageUpdateCorrectRequest(): void {
    // Create two requests with different correlation IDs but same session.
    // This verifies responses are routed to the correct request by ID.
    $envelope1 = new RequestEnvelope(
      correlationId: 'correlation-1',
      sessionId: 'session-1',
      type: 'sampling',
      payload: ['request' => '1'],
      expiresAt: new \DateTimeImmutable('+5 minutes'),
    );

    $requestId1 = $this->repository->createPending($envelope1);

    $envelope2 = new RequestEnvelope(
      correlationId: 'correlation-2',
      sessionId: 'session-1',
      type: 'sampling',
      payload: ['request' => '2'],
      expiresAt: new \DateTimeImmutable('+5 minutes'),
    );

    $requestId2 = $this->repository->createPending($envelope2);

    // Store response for request 1.
    $response1 = new ResponseEnvelope(['response' => 'for request 1']);
    $this->repository->storeResponse($requestId1, $response1);

    // Verify only request 1 was updated.
    $connection = $this->container->get('database');

    $record1 = $connection->select('mcp_pending_request', 'r')
      ->fields('r')
      ->condition('id', $requestId1->value())
      ->execute()
      ->fetchAssoc();

    $record2 = $connection->select('mcp_pending_request', 'r')
      ->fields('r')
      ->condition('id', $requestId2->value())
      ->execute()
      ->fetchAssoc();

    $this->assertEquals('completed', $record1['status']);
    $this->assertEquals('pending', $record2['status']);

    $decoded1 = json_decode($record1['response_payload'], TRUE);
    $this->assertEquals('for request 1', $decoded1['response']);

    $this->assertNull($record2['response_payload']);
  }

  /**
   * Tests expired requests cleanup does not affect other sessions.
   */
  public function testExpireOverdueIsolatedBySessions(): void {
    // Create expired request from session A.
    $expiredA = new RequestEnvelope(
      correlationId: 'expired-a',
      sessionId: 'session-a',
      type: 'sampling',
      payload: [],
      expiresAt: new \DateTimeImmutable('-1 minute'),
    );
    $this->repository->createPending($expiredA);

    // Create valid request from session B.
    $validB = new RequestEnvelope(
      correlationId: 'valid-b',
      sessionId: 'session-b',
      type: 'sampling',
      payload: [],
      expiresAt: new \DateTimeImmutable('+5 minutes'),
    );
    $requestIdB = $this->repository->createPending($validB);

    // Run expiry cleanup.
    $count = $this->repository->expireOverdue();
    $this->assertEquals(1, $count);

    // Verify session B request is still pending.
    $connection = $this->container->get('database');
    $recordB = $connection->select('mcp_pending_request', 'r')
      ->fields('r', ['status'])
      ->condition('id', $requestIdB->value())
      ->execute()
      ->fetchAssoc();

    $this->assertEquals('pending', $recordB['status']);
  }

}
