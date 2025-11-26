<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\PendingRequest\PendingRequestRepository;
use Drupal\mcp_server\PendingRequest\RequestEnvelope;
use Drupal\mcp_server\PendingRequest\ResponseEnvelope;

/**
 * Tests the PendingRequestRepository service.
 *
 * @group mcp_server
 * @coversDefaultClass \Drupal\mcp_server\PendingRequest\PendingRequestRepository
 */
final class PendingRequestRepositoryTest extends KernelTestBase {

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
   * Tests creating a pending request.
   *
   * @covers ::createPending
   */
  public function testCreatePending(): void {
    $envelope = new RequestEnvelope(
      correlationId: 'test-correlation-id',
      sessionId: 'test-session-id',
      type: 'sampling',
      payload: ['test' => 'data'],
      expiresAt: new \DateTimeImmutable('+5 minutes'),
    );

    $id = $this->repository->createPending($envelope);

    $this->assertGreaterThan(0, $id->value());

    // Verify the record was created.
    $record = \Drupal::database()
      ->select('mcp_pending_request', 'r')
      ->fields('r')
      ->condition('id', $id->value())
      ->execute()
      ->fetchAssoc();

    $this->assertNotEmpty($record);
    $this->assertEquals('test-correlation-id', $record['correlation_id']);
    $this->assertEquals('test-session-id', $record['session_id']);
    $this->assertEquals('sampling', $record['request_type']);
    $this->assertEquals('pending', $record['status']);
    $this->assertEquals(['test' => 'data'], json_decode($record['request_payload'], TRUE));
  }

  /**
   * Tests storing a response.
   *
   * @covers ::storeResponse
   */
  public function testStoreResponse(): void {
    $envelope = new RequestEnvelope(
      correlationId: 'test-correlation-id-2',
      sessionId: 'test-session-id-2',
      type: 'elicitation',
      payload: ['test' => 'data'],
      expiresAt: new \DateTimeImmutable('+5 minutes'),
    );

    $id = $this->repository->createPending($envelope);

    $response = new ResponseEnvelope(payload: ['response' => 'data']);
    $this->repository->storeResponse($id, $response);

    // Verify the response was stored.
    $record = \Drupal::database()
      ->select('mcp_pending_request', 'r')
      ->fields('r')
      ->condition('id', $id->value())
      ->execute()
      ->fetchAssoc();

    $this->assertEquals('completed', $record['status']);
    $this->assertEquals(['response' => 'data'], json_decode($record['response_payload'], TRUE));
  }

  /**
   * Tests awaiting a response that completes immediately.
   *
   * @covers ::awaitResponse
   */
  public function testAwaitResponseImmediate(): void {
    $envelope = new RequestEnvelope(
      correlationId: 'test-correlation-id-3',
      sessionId: 'test-session-id-3',
      type: 'sampling',
      payload: ['test' => 'data'],
      expiresAt: new \DateTimeImmutable('+5 minutes'),
    );

    $id = $this->repository->createPending($envelope);

    // Store response before awaiting.
    $response = new ResponseEnvelope(payload: ['immediate' => 'response']);
    $this->repository->storeResponse($id, $response);

    // Await with short deadline - should return immediately.
    $result = $this->repository->awaitResponse(
      $id,
      new \DateTimeImmutable('+1 second')
    );

    $this->assertNotNull($result);
    $this->assertEquals(['immediate' => 'response'], $result->payload);
  }

  /**
   * Tests awaiting a response that times out.
   *
   * @covers ::awaitResponse
   */
  public function testAwaitResponseTimeout(): void {
    $envelope = new RequestEnvelope(
      correlationId: 'test-correlation-id-4',
      sessionId: 'test-session-id-4',
      type: 'sampling',
      payload: ['test' => 'data'],
      expiresAt: new \DateTimeImmutable('+5 minutes'),
    );

    $id = $this->repository->createPending($envelope);

    // Await with very short deadline - should timeout.
    $result = $this->repository->awaitResponse(
      $id,
      new \DateTimeImmutable('+1 millisecond')
    );

    $this->assertNull($result);

    // Verify status was set to expired.
    $record = \Drupal::database()
      ->select('mcp_pending_request', 'r')
      ->fields('r', ['status'])
      ->condition('id', $id->value())
      ->execute()
      ->fetchAssoc();

    $this->assertEquals('expired', $record['status']);
  }

  /**
   * Tests expiring overdue requests.
   *
   * @covers ::expireOverdue
   */
  public function testExpireOverdue(): void {
    // Create a request that's already expired.
    $envelope = new RequestEnvelope(
      correlationId: 'test-correlation-id-5',
      sessionId: 'test-session-id-5',
      type: 'sampling',
      payload: ['test' => 'data'],
      expiresAt: new \DateTimeImmutable('-1 minute'),
    );

    $id = $this->repository->createPending($envelope);

    // Verify it's still pending.
    $record = \Drupal::database()
      ->select('mcp_pending_request', 'r')
      ->fields('r', ['status'])
      ->condition('id', $id->value())
      ->execute()
      ->fetchAssoc();

    $this->assertEquals('pending', $record['status']);

    // Run expiry cleanup.
    $count = $this->repository->expireOverdue();

    $this->assertEquals(1, $count);

    // Verify status was updated.
    $record = \Drupal::database()
      ->select('mcp_pending_request', 'r')
      ->fields('r', ['status'])
      ->condition('id', $id->value())
      ->execute()
      ->fetchAssoc();

    $this->assertEquals('expired', $record['status']);
  }

}
