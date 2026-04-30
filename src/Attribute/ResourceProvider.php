<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Attribute;

use Drupal\Component\Plugin\Attribute\Plugin;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Definition\ResourceProviderDefinition;

/**
 * Defines a Resource Provider attribute.
 *
 * Resource Provider plugins enumerate one or more concrete MCP resources
 * (not URI templates) and supply their content. Each enumerated resource
 * has a fully-qualified URI discoverable via the MCP `resources/list`
 * endpoint.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final class ResourceProvider extends Plugin {

  /**
   * Constructs a ResourceProvider attribute.
   *
   * @param string $id
   *   The plugin ID.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup $label
   *   The human-readable label.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup $description
   *   The description.
   * @param array $module_dependencies
   *   Array of module machine names this resource provider depends on.
   */
  public function __construct(
    public readonly string $id,
    public readonly TranslatableMarkup $label,
    public readonly TranslatableMarkup $description,
    public readonly array $module_dependencies = [],
  ) {}

  /**
   * Builds the runtime ResourceProviderDefinition for this attribute.
   */
  public function get(): ResourceProviderDefinition {
    $definition = new ResourceProviderDefinition(
      id: $this->id,
      label: $this->label,
      description: $this->description,
      module_dependencies: $this->module_dependencies,
    );
    $definition->setClass($this->getClass());
    if ($this->getProvider() !== NULL) {
      $definition->setProvider($this->getProvider());
    }
    return $definition;
  }

}
