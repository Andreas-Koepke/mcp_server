<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Component\Plugin\PluginBase;

/**
 * Base class for Prompt Argument Completion Provider plugins.
 */
abstract class PromptArgumentCompletionProviderBase extends PluginBase implements PromptArgumentCompletionProviderInterface {

  /**
   * {@inheritdoc}
   */
  abstract public function getCompletions(string $current_value, array $configuration): array;

}
