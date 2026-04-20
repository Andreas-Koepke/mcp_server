<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Attribute;

use Drupal\Component\Plugin\Attribute\AttributeBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Defines a Resource Template Provider attribute.
 *
 * Resource Template Provider plugins expose Drupal data as MCP resources
 * via parameterized URI templates with proper access control.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final class ResourceTemplateProvider extends AttributeBase {

  /**
   * Constructs a ResourceTemplateProvider attribute.
   *
   * @param string $id
   *   The plugin ID.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup $label
   *   The human-readable label.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup $description
   *   The description.
   * @param array $module_dependencies
   *   Array of module machine names this resource depends on.
   */
  public function __construct(
    public readonly string $id,
    public readonly TranslatableMarkup $label,
    public readonly TranslatableMarkup $description,
    public readonly array $module_dependencies = [],
  ) {}

}
