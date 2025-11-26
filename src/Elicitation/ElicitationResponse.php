<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Elicitation;

/**
 * Value object representing a user's response to an elicitation prompt.
 *
 * Normalizes responses from different prompt types into a consistent format.
 * Supports both single values (text, select) and multiple values
 * (multi-select).
 */
final readonly class ElicitationResponse {

  /**
   * Constructs an ElicitationResponse object.
   *
   * @param string|array $value
   *   The response value. String for text/select, array for multi-select.
   */
  public function __construct(
    public string|array $value,
  ) {}

  /**
   * Creates a response from decoded JSON response data.
   *
   * Handles both single-value responses (value key) and multi-value responses
   * (values key) to accommodate different prompt types.
   *
   * @param array $data
   *   Decoded response payload from the client.
   *
   * @return self
   *   New response instance.
   */
  public static function fromArray(array $data): self {
    $value = $data['value'] ?? $data['values'] ?? '';
    return new self($value);
  }

  /**
   * Returns the response as a string.
   *
   * For array values (multi-select), joins them with commas.
   *
   * @return string
   *   String representation of the response value.
   */
  public function asString(): string {
    return is_array($this->value) ? implode(', ', $this->value) : $this->value;
  }

  /**
   * Returns the response as an array.
   *
   * For string values (text/select), wraps them in an array.
   *
   * @return array
   *   Array representation of the response value.
   */
  public function asArray(): array {
    return is_array($this->value) ? $this->value : [$this->value];
  }

}
