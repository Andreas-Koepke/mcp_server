<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Elicitation;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\mcp_server\PendingRequest\PendingRequestRepository;
use Drupal\mcp_server\PendingRequest\RequestEnvelope;
use Drupal\mcp_server\PendingRequest\PendingRequestId;
use Drupal\mcp_server\Session\SessionContext;
use Drupal\mcp_server\Streaming\StreamingResult;
use Ramsey\Uuid\Uuid;

/**
 * Coordinates user input requests (elicitation) with MCP clients.
 *
 * Manages the full lifecycle of elicitation requests:
 * - Creates pending requests in repository
 * - Returns streaming results for SSE transport
 * - Polls for user responses with configurable timeout.
 */
final readonly class ElicitationCoordinator {

  /**
   * Constructs an ElicitationCoordinator object.
   *
   * @param \Drupal\mcp_server\PendingRequest\PendingRequestRepository $repository
   *   Repository for managing pending requests.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   Config factory for accessing timeout settings.
   */
  public function __construct(
    private PendingRequestRepository $repository,
    private ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * Requests user input from the MCP client.
   *
   * Creates a pending elicitation request and returns a streaming result that
   * will be handled by the SSE transport layer. The calling code should then
   * call awaitInput() to poll for the user's response.
   *
   * @param \Drupal\mcp_server\Elicitation\ElicitationPrompt $prompt
   *   The prompt to present to the user.
   * @param \Drupal\mcp_server\Session\SessionContext $session
   *   Current session context.
   *
   * @return \Drupal\mcp_server\Streaming\StreamingResult
   *   Streaming result containing prompt metadata for SSE emission.
   */
  public function requestInput(
    ElicitationPrompt $prompt,
    SessionContext $session,
  ): StreamingResult {
    // Generate correlation ID.
    $correlationId = Uuid::uuid4()->toString();

    // Calculate expiry (longer timeout for user interaction).
    $timeout = $this->configFactory
      ->get('mcp_server.settings')
      ->get('pending.elicitation_timeout') ?? 60;
    $expiresAt = new \DateTimeImmutable("+{$timeout} seconds");

    // Create pending request.
    $envelope = new RequestEnvelope(
      correlationId: $correlationId,
      sessionId: $session->sessionId,
      type: 'elicitation',
      payload: $prompt->toArray(),
      expiresAt: $expiresAt,
    );

    $requestId = $this->repository->createPending($envelope);

    // Return streaming result with metadata.
    return new StreamingResult(
      method: 'prompts/get',
      params: [
        'correlationId' => $correlationId,
        'prompt' => $prompt->toArray(),
      ],
      metadata: [
        'requestId' => $requestId->value(),
        'expiresAt' => $expiresAt->format(\DateTimeInterface::RFC3339),
      ],
    );
  }

  /**
   * Waits for and retrieves the user response.
   *
   * Polls the repository until the user responds, the request expires, or the
   * deadline is reached. Uses the repository's polling mechanism which
   * respects the configured poll interval.
   *
   * @param \Drupal\mcp_server\PendingRequest\PendingRequestId $requestId
   *   The pending request ID to await.
   * @param \DateTimeImmutable $deadline
   *   Absolute deadline for waiting.
   *
   * @return \Drupal\mcp_server\Elicitation\ElicitationResponse|null
   *   The user's response if received, NULL if timeout or expired.
   */
  public function awaitInput(
    PendingRequestId $requestId,
    \DateTimeImmutable $deadline,
  ): ?ElicitationResponse {
    $responseEnvelope = $this->repository->awaitResponse($requestId, $deadline);

    if ($responseEnvelope === NULL) {
      return NULL;
    }

    return ElicitationResponse::fromArray($responseEnvelope->payload);
  }

  /**
   * Validates response data against prompt requirements.
   *
   * Ensures the response payload matches the expected format for the prompt
   * type (text, select, or multi-select).
   *
   * @param array $responseData
   *   The response payload from the client.
   * @param \Drupal\mcp_server\Elicitation\ElicitationPrompt $prompt
   *   The original prompt that was sent.
   *
   * @throws \InvalidArgumentException
   *   If the response format is invalid for the prompt type.
   */
  public function validateResponse(
    array $responseData,
    ElicitationPrompt $prompt,
  ): void {
    switch ($prompt->type) {
      case ElicitationPrompt::TYPE_TEXT:
        if (!isset($responseData['value']) || !is_string($responseData['value'])) {
          throw new \InvalidArgumentException(
            'Text response must contain string value'
          );
        }
        break;

      case ElicitationPrompt::TYPE_SELECT:
        if (!isset($responseData['value']) || !is_string($responseData['value'])) {
          throw new \InvalidArgumentException(
            'Select response must contain string value'
          );
        }
        // Validate value is in options if options provided.
        if ($prompt->options) {
          $validIds = array_column($prompt->options, 'id');
          if (!in_array($responseData['value'], $validIds, TRUE)) {
            throw new \InvalidArgumentException(
              'Invalid option selected'
            );
          }
        }
        break;

      case ElicitationPrompt::TYPE_MULTI_SELECT:
        if (!isset($responseData['values']) || !is_array($responseData['values'])) {
          throw new \InvalidArgumentException(
            'Multi-select response must contain array of values'
          );
        }
        break;
    }
  }

}
