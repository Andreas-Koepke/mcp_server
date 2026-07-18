<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

/**
 * Shared invocation contract for MCP completion provider plugins.
 *
 * Prompt argument and resource URI-variable completion providers are
 * discovered through distinct plugin types, yet both are adapted to the MCP SDK
 * by the same PluginProviderAdapter. This interface isolates the single
 * invocation method the adapter depends on so the adapter can stay agnostic of
 * the discovery type.
 */
interface CompletionProviderInterface {

  /**
   * Gets completions for a given current value.
   *
   * @param string $current_value
   *   The current value to get completions for.
   * @param array $configuration
   *   Plugin configuration from the owning declaration.
   *
   * @return string[]
   *   Array of completion values.
   */
  public function getCompletions(string $current_value, array $configuration): array;

}
