<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel;

use Drupal\mcp_server\PendingRequest\PendingRequestId;
use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Elicitation\ElicitationCoordinator;
use Drupal\mcp_server\Elicitation\ElicitationPrompt;
use Drupal\mcp_server\PendingRequest\ResponseEnvelope;
use Drupal\mcp_server\Sampling\SamplingCoordinator;
use Drupal\mcp_server\Sampling\SamplingInstruction;
use Drupal\mcp_server\Session\SessionContext;

/**
 * Tests coordinator integration with repository and config.
 *
 * These tests verify coordinator business logic in a real environment with
 * database and configuration services.
 *
 * @group mcp_server
 */
final class CoordinatorIntegrationTest extends KernelTestBase {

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
   * The sampling coordinator service.
   *
   * @var \Drupal\mcp_server\Sampling\SamplingCoordinator
   */
  private SamplingCoordinator $samplingCoordinator;

  /**
   * The elicitation coordinator service.
   *
   * @var \Drupal\mcp_server\Elicitation\ElicitationCoordinator
   */
  private ElicitationCoordinator $elicitationCoordinator;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installSchema('mcp_server', ['mcp_pending_request']);
    $this->installConfig(['mcp_server']);

    $this->samplingCoordinator = $this->container->get('mcp_server.sampling_coordinator');
    $this->elicitationCoordinator = $this->container->get('mcp_server.elicitation_coordinator');
  }

  /**
   * Tests sampling correlation ID format.
   */
  public function testSamplingCorrelationIdFormat(): void {
    $session = new SessionContext(
      sessionId: 'test-session-corr',
      expiry: time() + 3600,
      roots: [],
    );

    $instruction = new SamplingInstruction([
      ['role' => 'user', 'content' => 'test'],
    ]);

    $result = $this->samplingCoordinator->requestCompletion($instruction, $session);

    // Verify UUID v4 format.
    $this->assertMatchesRegularExpression(
      '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
      $result->params['correlationId']
    );
  }

  /**
   * Tests sampling creates pending request in database.
   */
  public function testSamplingCreatesPendingRequest(): void {
    $session = new SessionContext(
      sessionId: 'test-session-sampling',
      expiry: time() + 3600,
      roots: [],
    );

    $instruction = new SamplingInstruction([
      ['role' => 'user', 'content' => 'Analyze this'],
    ]);

    $result = $this->samplingCoordinator->requestCompletion($instruction, $session);

    // Verify record created in database.
    $record = $this->container->get('database')
      ->select('mcp_pending_request', 'r')
      ->fields('r')
      ->condition('correlation_id', $result->params['correlationId'])
      ->execute()
      ->fetchAssoc();

    $this->assertNotEmpty($record);
    $this->assertEquals('test-session-sampling', $record['session_id']);
    $this->assertEquals('sampling', $record['request_type']);
    $this->assertEquals('pending', $record['status']);
  }

  /**
   * Tests sampling timeout handling.
   */
  public function testSamplingTimeoutHandling(): void {
    $session = new SessionContext(
      sessionId: 'test-session-timeout',
      expiry: time() + 3600,
      roots: [],
    );

    $instruction = new SamplingInstruction([
      ['role' => 'user', 'content' => 'test'],
    ]);

    $result = $this->samplingCoordinator->requestCompletion($instruction, $session);

    // Await with past deadline should timeout immediately.
    $deadline = new \DateTimeImmutable('-1 second');
    $response = $this->samplingCoordinator->awaitCompletion(
      new PendingRequestId($result->metadata['requestId']),
      $deadline
    );

    $this->assertNull($response);
  }

  /**
   * Tests elicitation correlation ID format.
   */
  public function testElicitationCorrelationIdFormat(): void {
    $session = new SessionContext(
      sessionId: 'test-session-elicit-corr',
      expiry: time() + 3600,
      roots: [],
    );

    $prompt = ElicitationPrompt::text('Name?');

    $result = $this->elicitationCoordinator->requestInput($prompt, $session);

    // Verify UUID v4 format.
    $this->assertMatchesRegularExpression(
      '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
      $result->params['correlationId']
    );
  }

  /**
   * Tests elicitation creates pending request in database.
   */
  public function testElicitationCreatesPendingRequest(): void {
    $session = new SessionContext(
      sessionId: 'test-session-elicitation',
      expiry: time() + 3600,
      roots: [],
    );

    $prompt = ElicitationPrompt::text('Enter name:');

    $result = $this->elicitationCoordinator->requestInput($prompt, $session);

    // Verify record created in database.
    $record = $this->container->get('database')
      ->select('mcp_pending_request', 'r')
      ->fields('r')
      ->condition('correlation_id', $result->params['correlationId'])
      ->execute()
      ->fetchAssoc();

    $this->assertNotEmpty($record);
    $this->assertEquals('test-session-elicitation', $record['session_id']);
    $this->assertEquals('elicitation', $record['request_type']);
    $this->assertEquals('pending', $record['status']);
  }

  /**
   * Tests elicitation response validation logic.
   */
  public function testElicitationResponseValidation(): void {
    $options = [
      ['id' => 'opt1', 'label' => 'Option 1'],
      ['id' => 'opt2', 'label' => 'Option 2'],
    ];

    $prompt = ElicitationPrompt::select('Choose:', $options);

    // Valid response.
    $this->elicitationCoordinator->validateResponse(['value' => 'opt1'], $prompt);
    $this->assertTrue(TRUE);

    // Invalid option.
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('Invalid option selected');
    $this->elicitationCoordinator->validateResponse(['value' => 'invalid'], $prompt);
  }

  /**
   * Tests complete request-response cycle.
   */
  public function testCompleteRequestResponseCycle(): void {
    $session = new SessionContext(
      sessionId: 'test-session-cycle',
      expiry: time() + 3600,
      roots: [],
    );

    $instruction = new SamplingInstruction([
      ['role' => 'user', 'content' => 'test'],
    ]);

    // Create request.
    $result = $this->samplingCoordinator->requestCompletion($instruction, $session);
    $requestId = new PendingRequestId($result->metadata['requestId']);

    // Store response.
    $repository = $this->container->get('mcp_server.pending_request_repository');
    $response = new ResponseEnvelope([
      'role' => 'assistant',
      'content' => ['type' => 'text', 'text' => 'Response'],
      'model' => 'test-model',
    ]);
    $repository->storeResponse($requestId, $response);

    // Await should return immediately.
    $deadline = new \DateTimeImmutable('+5 seconds');
    $samplingResponse = $this->samplingCoordinator->awaitCompletion($requestId, $deadline);

    $this->assertNotNull($samplingResponse);
    $this->assertEquals('assistant', $samplingResponse->role);
    $this->assertEquals('Response', $samplingResponse->content);
  }

}
