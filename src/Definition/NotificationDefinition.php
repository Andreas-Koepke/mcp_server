<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Definition;

use Drupal\Component\Plugin\Definition\PluginDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Runtime plugin definition for Notification provider plugins.
 *
 * Constructed by the #[Notification] attribute via get(); flows through
 * NotificationProviderManager::getDefinitions() into the runtime.
 */
final class NotificationDefinition extends PluginDefinition {

  /**
   * Constructs a NotificationDefinition.
   */
  public function __construct(
    string $id,
    public readonly TranslatableMarkup $label,
    public readonly ?TranslatableMarkup $description = NULL,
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
