<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Attribute;

use Drupal\Component\Plugin\Attribute\AttributeBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Defines a Tool plugin attribute.
 *
 * Tool plugins expose functionality through the MCP protocol, allowing
 * AI clients to execute operations on the Drupal site.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final class Tool extends AttributeBase {

  /**
   * Constructs a Tool attribute.
   *
   * @param string $id
   *   The plugin ID.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup $label
   *   The human-readable label.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup $description
   *   The description.
   * @param array $module_dependencies
   *   Array of module machine names this tool depends on.
   * @param string|null $deriver
   *   Fully qualified class name of a deriver that emits derivatives of this
   *   plugin.
   */
  public function __construct(
    public readonly string $id,
    public readonly TranslatableMarkup $label,
    public readonly TranslatableMarkup $description,
    public readonly array $module_dependencies = [],
    public readonly ?string $deriver = NULL,
  ) {}

}
