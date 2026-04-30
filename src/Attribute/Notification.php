<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Attribute;

use Drupal\Component\Plugin\Attribute\Plugin;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Definition\NotificationDefinition;

/**
 * Defines a Notification provider plugin attribute.
 *
 * Notification provider plugins declare which MCP notifications
 * they can emit, allowing the server to advertise supported
 * notifications to connected clients.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final class Notification extends Plugin {

  /**
   * Constructs a Notification attribute.
   *
   * @param string $id
   *   The plugin ID.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup $label
   *   The human-readable label.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup|null $description
   *   The description.
   */
  public function __construct(
    public readonly string $id,
    public readonly TranslatableMarkup $label,
    public readonly ?TranslatableMarkup $description = NULL,
  ) {}

  /**
   * Builds the runtime NotificationDefinition for this attribute.
   */
  public function get(): NotificationDefinition {
    $definition = new NotificationDefinition(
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
