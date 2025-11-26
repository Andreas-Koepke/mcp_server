<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Sampling;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\mcp_server\PendingRequest\PendingRequestId;
use Drupal\mcp_server\PendingRequest\PendingRequestRepository;
use Drupal\mcp_server\PendingRequest\RequestEnvelope;
use Drupal\mcp_server\Session\SessionContext;
use Ramsey\Uuid\Uuid;

/**
 * Coordinates LLM sampling requests via MCP protocol.
 *
 * This service provides the entry point for tools to request LLM sampling
 * from MCP clients. It manages the async request/response lifecycle by:
 * - Creating pending requests with correlation IDs
 * - Returning streaming results for SSE transport
 * - Polling for responses with configurable timeouts.
 */
final readonly class SamplingCoordinator {

  /**
   * Constructs a SamplingCoordinator object.
   *
   * @param \Drupal\mcp_server\PendingRequest\PendingRequestRepository $repository
   *   The pending request repository.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The configuration factory.
   */
  public function __construct(
    private PendingRequestRepository $repository,
    private ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * Requests an LLM completion and returns a streaming result.
   *
   * This method initiates a sampling request by:
   * 1. Generating a correlation UUID
   * 2. Creating a pending request in the repository
   * 3. Returning a streaming result for the transport layer.
   *
   * The transport layer (e.g., HTTP/SSE) will detect the StreamingResult
   * and emit it as a server-sent event. A separate handler should call
   * awaitCompletion() to poll for the client's response.
   *
   * @param \Drupal\mcp_server\Sampling\SamplingInstruction $instruction
   *   The sampling instruction with messages and parameters.
   * @param \Drupal\mcp_server\Session\SessionContext $session
   *   The session context.
   *
   * @return \Drupal\mcp_server\Sampling\StreamingResult
   *   A streaming result to be emitted via SSE.
   */
  public function requestCompletion(
    SamplingInstruction $instruction,
    SessionContext $session,
  ): StreamingResult {
    // Generate unique correlation ID for this request.
    $correlationId = Uuid::uuid4()->toString();

    // Calculate expiry based on configured timeout.
    $timeout = $this->configFactory
      ->get('mcp_server.settings')
      ->get('pending.sampling_timeout') ?? 25;
    $expiresAt = new \DateTimeImmutable("+{$timeout} seconds");

    // Create pending request envelope.
    $envelope = new RequestEnvelope(
      correlationId: $correlationId,
      sessionId: $session->sessionId,
      type: 'sampling',
      payload: $instruction->toArray(),
      expiresAt: $expiresAt,
    );

    // Store in repository and get request ID.
    $requestId = $this->repository->createPending($envelope);

    // Return streaming result with all sampling parameters.
    // The transport layer will convert this to SSE.
    return new StreamingResult(
      method: 'sampling/createMessage',
      params: [
        'correlationId' => $correlationId,
        'messages' => $instruction->messages,
        'modelPreferences' => $instruction->modelPreferences,
        'systemPrompt' => $instruction->systemPrompt,
        'maxTokens' => $instruction->maxTokens,
      ],
      metadata: [
        'requestId' => $requestId->value(),
        'expiresAt' => $expiresAt->format(\DateTimeInterface::RFC3339),
      ],
    );
  }

  /**
   * Waits for and retrieves the sampling response.
   *
   * This method polls the repository until either:
   * - A response is received (returns SamplingResponse)
   * - The deadline is exceeded (returns NULL for timeout)
   * - The request expires (returns NULL)
   * - The connection is aborted (returns NULL)
   *
   * This should be called after requestCompletion() to complete the
   * async request/response cycle. The deadline should match the timeout
   * used when creating the request.
   *
   * @param \Drupal\mcp_server\PendingRequest\PendingRequestId $requestId
   *   The pending request ID to await.
   * @param \DateTimeImmutable $deadline
   *   The absolute deadline for waiting.
   *
   * @return \Drupal\mcp_server\Sampling\SamplingResponse|null
   *   The sampling response if completed, NULL if timed out or expired.
   */
  public function awaitCompletion(
    PendingRequestId $requestId,
    \DateTimeImmutable $deadline,
  ): ?SamplingResponse {
    // Poll repository until response or timeout.
    $responseEnvelope = $this->repository->awaitResponse(
      $requestId,
      $deadline
    );

    // Handle timeout or expiration.
    if ($responseEnvelope === NULL) {
      return NULL;
    }

    // Transform response payload into domain object.
    return SamplingResponse::fromArray($responseEnvelope->payload);
  }

}
