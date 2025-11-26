<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Sampling;

/**
 * Value object representing a sampling response from an LLM.
 *
 * This encapsulates the response data received from an MCP client after
 * completing a sampling request. It provides structured access to the message
 * content, role, model used, and stop reason.
 */
final readonly class SamplingResponse {

  /**
   * Constructs a SamplingResponse object.
   *
   * @param string $role
   *   The role of the message (typically 'assistant').
   * @param string $content
   *   The text content of the response.
   * @param string|null $model
   *   Optional model name that generated the response.
   * @param string|null $stopReason
   *   Optional reason why generation stopped (e.g., 'endTurn', 'maxTokens').
   */
  public function __construct(
    public string $role,
    public string $content,
    public ?string $model = NULL,
    public ?string $stopReason = NULL,
  ) {}

  /**
   * Creates a SamplingResponse from array data.
   *
   * Parses response payload from the MCP sampling/createMessage result format
   * and extracts text content from the content structure.
   *
   * @param array $data
   *   Associative array with response data following MCP format.
   *
   * @return self
   *   New SamplingResponse instance.
   */
  public static function fromArray(array $data): self {
    $content = '';
    if (isset($data['content'])) {
      // Handle both direct text and structured content format.
      if (is_string($data['content'])) {
        $content = $data['content'];
      }
      elseif (is_array($data['content'])) {
        // Extract text from content array.
        if (isset($data['content']['text'])) {
          $content = $data['content']['text'];
        }
        // Handle array of content items (first text item).
        elseif (isset($data['content'][0]['text'])) {
          $content = $data['content'][0]['text'];
        }
      }
    }

    return new self(
      role: $data['role'] ?? 'assistant',
      content: $content,
      model: $data['model'] ?? NULL,
      stopReason: $data['stopReason'] ?? NULL,
    );
  }

}
