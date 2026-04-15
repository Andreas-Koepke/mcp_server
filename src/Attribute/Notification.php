<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Attribute;

use Drupal\Component\Plugin\Attribute\AttributeBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Defines a Notification provider plugin attribute.
 *
 * Notification provider plugins declare which MCP notifications
 * they can emit, allowing the server to advertise supported
 * notifications to connected clients.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final class Notification extends AttributeBase {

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

}
