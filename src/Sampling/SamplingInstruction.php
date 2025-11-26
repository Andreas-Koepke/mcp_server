<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Sampling;

/**
 * Value object representing a sampling instruction for LLM requests.
 *
 * This encapsulates the parameters needed to request LLM sampling from an
 * MCP client. It provides a structured way to build sampling requests with
 * messages, model preferences, system prompts, and token limits.
 */
final readonly class SamplingInstruction {

  /**
   * Constructs a SamplingInstruction object.
   *
   * @param array $messages
   *   Array of message objects with 'role' and 'content' keys following the
   *   MCP sampling format.
   * @param array|null $modelPreferences
   *   Optional model preferences for sampling (e.g., hints, cost priority).
   * @param string|null $systemPrompt
   *   Optional system prompt to prepend to the conversation.
   * @param int|null $maxTokens
   *   Optional maximum tokens for the completion.
   */
  public function __construct(
    public array $messages,
    public ?array $modelPreferences = NULL,
    public ?string $systemPrompt = NULL,
    public ?int $maxTokens = NULL,
  ) {}

  /**
   * Converts instruction to array format for JSON serialization.
   *
   * Filters out NULL values to produce a clean payload matching the MCP
   * sampling/createMessage schema.
   *
   * @return array
   *   Array representation with only non-NULL values.
   */
  public function toArray(): array {
    return array_filter([
      'messages' => $this->messages,
      'modelPreferences' => $this->modelPreferences,
      'systemPrompt' => $this->systemPrompt,
      'maxTokens' => $this->maxTokens,
    ], fn($v) => $v !== NULL);
  }

}
