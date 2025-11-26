<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Elicitation;

/**
 * Value object representing an elicitation prompt for user input.
 *
 * Supports three prompt types:
 * - text: Free-form text input
 * - select: Single-choice selection from options
 * - multi-select: Multiple-choice selection from options.
 */
final readonly class ElicitationPrompt {

  public const TYPE_TEXT = 'text';
  public const TYPE_SELECT = 'select';
  public const TYPE_MULTI_SELECT = 'multi-select';

  /**
   * Constructs an ElicitationPrompt object.
   *
   * @param string $type
   *   Prompt type: 'text', 'select', or 'multi-select'.
   * @param string $question
   *   The question to present to the user.
   * @param array|null $options
   *   Options for select/multi-select prompts. Each option should have
   *   'id' and 'label' keys.
   * @param string|null $defaultValue
   *   Default value for the prompt.
   * @param string|null $placeholder
   *   Placeholder text for text inputs.
   *
   * @throws \InvalidArgumentException
   *   If the prompt type is invalid or required fields are missing.
   */
  public function __construct(
    public string $type,
    public string $question,
    public ?array $options = NULL,
    public ?string $defaultValue = NULL,
    public ?string $placeholder = NULL,
  ) {
    if (!in_array($type, [self::TYPE_TEXT, self::TYPE_SELECT, self::TYPE_MULTI_SELECT], TRUE)) {
      throw new \InvalidArgumentException("Invalid prompt type: {$type}");
    }

    if (in_array($type, [self::TYPE_SELECT, self::TYPE_MULTI_SELECT], TRUE) && empty($options)) {
      throw new \InvalidArgumentException("Options required for {$type} prompt");
    }
  }

  /**
   * Converts the prompt to an array for serialization.
   *
   * @return array
   *   Array representation of the prompt with null values filtered out.
   */
  public function toArray(): array {
    return array_filter([
      'type' => $this->type,
      'question' => $this->question,
      'options' => $this->options,
      'defaultValue' => $this->defaultValue,
      'placeholder' => $this->placeholder,
    ], fn($v) => $v !== NULL);
  }

  /**
   * Creates a text prompt.
   *
   * @param string $question
   *   The question to present to the user.
   * @param string|null $defaultValue
   *   Default value for the input.
   * @param string|null $placeholder
   *   Placeholder text for the input field.
   *
   * @return self
   *   New text prompt instance.
   */
  public static function text(
    string $question,
    ?string $defaultValue = NULL,
    ?string $placeholder = NULL,
  ): self {
    return new self(self::TYPE_TEXT, $question, NULL, $defaultValue, $placeholder);
  }

  /**
   * Creates a single-select prompt.
   *
   * @param string $question
   *   The question to present to the user.
   * @param array $options
   *   Array of options, each with 'id' and 'label' keys.
   * @param string|null $defaultValue
   *   Default selected option ID.
   *
   * @return self
   *   New select prompt instance.
   */
  public static function select(
    string $question,
    array $options,
    ?string $defaultValue = NULL,
  ): self {
    return new self(self::TYPE_SELECT, $question, $options, $defaultValue);
  }

  /**
   * Creates a multi-select prompt.
   *
   * @param string $question
   *   The question to present to the user.
   * @param array $options
   *   Array of options, each with 'id' and 'label' keys.
   * @param array|null $defaultValues
   *   Array of default selected option IDs.
   *
   * @return self
   *   New multi-select prompt instance.
   */
  public static function multiSelect(
    string $question,
    array $options,
    ?array $defaultValues = NULL,
  ): self {
    return new self(
      self::TYPE_MULTI_SELECT,
      $question,
      $options,
      $defaultValues ? json_encode($defaultValues) : NULL,
    );
  }

}
