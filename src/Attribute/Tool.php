<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Attribute;

use Drupal\Component\Plugin\Attribute\Plugin;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Definition\ToolDefinition;

/**
 * Defines a Tool plugin attribute.
 *
 * Tool plugins expose functionality through the MCP protocol, allowing
 * AI clients to execute operations on the Drupal site. The attribute is
 * the authoring surface; attribute discovery calls get() to build a typed
 * ToolDefinition that flows through the manager into McpServerFactory.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final class Tool extends Plugin {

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
   * @param class-string|null $deriver
   *   Fully qualified class name of a deriver that emits derivatives of
   *   this plugin.
   * @param array $inputSchema
   *   JSON Schema describing the tool's input parameters.
   * @param array|null $outputSchema
   *   Optional JSON Schema for the tool's output. NULL means no schema.
   * @param bool $readOnly
   *   Whether the tool only reads data (no side effects).
   * @param bool $destructive
   *   Whether the tool may modify or delete data.
   * @param bool $idempotent
   *   Whether repeated identical calls produce no additional effect.
   * @param bool $openWorld
   *   Whether the tool may interact with external entities.
   * @param array<string, mixed> $meta
   *   Arbitrary MCP metadata, serialized as _meta on the tool definition.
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
    public readonly array $meta = [],
  ) {}

  /**
   * Builds the runtime ToolDefinition consumed by the plugin manager.
   *
   * Mirrors the #[EntityType] pattern in Drupal core: the attribute is the
   * authoring surface, and this method produces the typed object that
   * actually flows through getDefinitions(). Derivative-only fields
   * (toolId, mcpToolConfigId) are intentionally absent here — derivers
   * populate them via ToolDefinition::withDerivative().
   */
  public function get(): ToolDefinition {
    $definition = new ToolDefinition(
      id: $this->id,
      label: $this->label,
      description: $this->description,
      module_dependencies: $this->module_dependencies,
      deriver: $this->deriver,
      inputSchema: $this->inputSchema,
      outputSchema: $this->outputSchema,
      readOnly: $this->readOnly,
      destructive: $this->destructive,
      idempotent: $this->idempotent,
      openWorld: $this->openWorld,
      meta: $this->meta,
    );
    $definition->setClass($this->getClass());
    if ($this->getProvider() !== NULL) {
      $definition->setProvider($this->getProvider());
    }
    return $definition;
  }

}
