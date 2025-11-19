<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Annotation;

use Drupal\Component\Plugin\Attribute\AttributeBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Defines a Resource Template attribute for plugin discovery.
 *
 * Resource template plugins use this attribute to declare their metadata,
 * including dependencies and descriptive information.
 *
 * @Annotation
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
class ResourceTemplate extends AttributeBase {

  /**
   * Constructs a ResourceTemplate attribute.
   *
   * @param string $id
   *   The plugin ID.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup $label
   *   The human-readable label.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup $description
   *   The description.
   * @param array $dependencies
   *   Array of module machine names this resource depends on.
   */
  public function __construct(
    public readonly string $id,
    public readonly TranslatableMarkup $label,
    public readonly TranslatableMarkup $description,
    public readonly array $dependencies = [],
  ) {}

}
