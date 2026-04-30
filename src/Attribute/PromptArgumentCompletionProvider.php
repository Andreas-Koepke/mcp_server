<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Attribute;

use Drupal\Component\Plugin\Attribute\Plugin;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Definition\PromptArgumentCompletionProviderDefinition;

/**
 * Defines a Prompt Argument Completion Provider attribute.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final class PromptArgumentCompletionProvider extends Plugin {

  /**
   * Constructs a PromptArgumentCompletionProvider attribute.
   *
   * @param string $id
   *   The plugin ID.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup $label
   *   The human-readable name.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup $description
   *   The description.
   */
  public function __construct(
    public readonly string $id,
    public readonly TranslatableMarkup $label,
    public readonly TranslatableMarkup $description,
  ) {}

  /**
   * Builds the runtime PromptArgumentCompletionProviderDefinition.
   */
  public function get(): PromptArgumentCompletionProviderDefinition {
    $definition = new PromptArgumentCompletionProviderDefinition(
      id: $this->id,
      label: $this->label,
      description: $this->description,
    );
    $definition->setClass($this->getClass());
    if ($this->getProvider() !== NULL) {
      $definition->setProvider($this->getProvider());
    }
    return $definition;
  }

}
