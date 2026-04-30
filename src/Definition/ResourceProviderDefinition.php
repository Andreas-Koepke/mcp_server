<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Definition;

use Drupal\Component\Plugin\Definition\PluginDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Runtime plugin definition for ResourceProvider plugins.
 *
 * Constructed by the #[ResourceProvider] attribute via get(); flows through
 * ResourceProviderManager::getDefinitions() into the runtime.
 */
final class ResourceProviderDefinition extends PluginDefinition {

  /**
   * Constructs a ResourceProviderDefinition.
   */
  public function __construct(
    string $id,
    public readonly TranslatableMarkup $label,
    public readonly TranslatableMarkup $description,
    public readonly array $module_dependencies = [],
  ) {
    $this->id = $id;
  }

  /**
   * Sets the plugin provider.
   *
   * @param string $provider
   *   The provider (typically a module machine name).
   *
   * @return $this
   */
  public function setProvider($provider): static {
    $this->provider = $provider;
    return $this;
  }

}
