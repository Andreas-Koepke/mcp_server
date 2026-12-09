<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Capability\Loader;

use Drupal\mcp_server\Plugin\ArgumentCompletionProviderInterface;
use Mcp\Server\Capability\Completion\ProviderInterface;

/**
 * Adapts Drupal completion provider plugins to MCP SDK ProviderInterface.
 *
 * @internal
 */
final class PluginProviderAdapter implements ProviderInterface {

  /**
   * Constructs a PluginProviderAdapter.
   *
   * @param \Drupal\mcp_server\Plugin\ArgumentCompletionProviderInterface $plugin
   *   The Drupal argument completion provider plugin instance.
   * @param array $configuration
   *   The plugin configuration.
   */
  public function __construct(
    private readonly ArgumentCompletionProviderInterface $plugin,
    private readonly array $configuration,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function getCompletions(string $currentValue): array {
    return $this->plugin->getCompletions($currentValue, $this->configuration);
  }

}
