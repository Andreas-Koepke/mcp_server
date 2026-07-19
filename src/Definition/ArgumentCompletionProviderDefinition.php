<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Definition;

use Drupal\Component\Plugin\Definition\PluginDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Runtime plugin definition for ArgumentCompletionProvider plugins.
 *
 * Constructed by the #[ArgumentCompletionProvider] attribute via get(); flows
 * through the matching plugin manager's getDefinitions() into the runtime.
 */
final class ArgumentCompletionProviderDefinition extends PluginDefinition {

  /**
   * Constructs an ArgumentCompletionProviderDefinition.
   */
  public function __construct(
    string $id,
    public readonly TranslatableMarkup $label,
    public readonly TranslatableMarkup $description,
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
