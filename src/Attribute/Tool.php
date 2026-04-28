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
   *   Fully qualified class name of a deriver that emits derivatives of
   *   this plugin.
   * @param array $inputSchema
   *   JSON Schema describing the tool's input parameters. Merged into
   *   the plugin definition by the attribute discovery layer.
   * @param array|null $outputSchema
   *   Optional JSON Schema for the tool's output. NULL means no schema
   *   is declared.
   * @param bool $readOnly
   *   Whether the tool only reads data (no side effects). Defaults to
   *   FALSE per MCP spec.
   * @param bool $destructive
   *   Whether the tool may modify or delete data. Defaults to TRUE
   *   (safe assumption per MCP spec).
   * @param bool $idempotent
   *   Whether repeated identical calls produce no additional effect.
   *   Defaults to FALSE.
   * @param bool $openWorld
   *   Whether the tool may interact with external entities. Defaults
   *   to TRUE per MCP spec.
   */
  public function __construct(
    public readonly string $id,
    public readonly TranslatableMarkup $label,
    public readonly TranslatableMarkup $description,
    public readonly array $module_dependencies = [],
    public readonly ?string $deriver = NULL,
    public readonly array $inputSchema = [],
    public readonly ?array $outputSchema = NULL,
    public readonly bool $readOnly = FALSE,
    public readonly bool $destructive = TRUE,
    public readonly bool $idempotent = FALSE,
    public readonly bool $openWorld = TRUE,
  ) {}

}
