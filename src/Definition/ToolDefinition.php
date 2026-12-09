<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Definition;

use Drupal\Component\Plugin\Definition\DerivablePluginDefinitionInterface;
use Drupal\Component\Plugin\Definition\PluginDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Plugin\Discovery\WireSafeDerivativeDiscoveryDecorator;

/**
 * Runtime plugin definition for Tool plugins.
 *
 * Carries every field the MCP server runtime needs to register a tool with
 * the SDK builder. Constructed by the #[Tool] attribute via Tool::get();
 * derivers produce additional instances by cloning a base via
 * withDerivative(). Derivative-only fields (toolId, mcpToolConfigId)
 * default to NULL on non-derivative instances.
 */
final class ToolDefinition extends PluginDefinition implements DerivablePluginDefinitionInterface {

  /**
   * Mutable deriver class string used by setDeriver() callers.
   *
   * Wraps the readonly $deriver constructor property so the discovery layer
   * can call setDeriver() without mutating the typed instance.
   */
  private ?string $derivedClass = NULL;

  /**
   * The name MCP clients see for the tool.
   *
   * The plugin ID, unless a ToolBuildEvent subscriber changed it when the
   * definitions were discovered. Stored here so it is cached with the
   * definitions and stays the same across requests.
   */
  public readonly string $publicName;

  /**
   * Constructs a ToolDefinition.
   *
   * The $deriver argument is stored privately so the array cast performed
   * by Drupal's DerivativeDiscoveryDecorator does not see a public
   * "deriver" key — that branch unconditionally also reads ['id'] and
   * would override the typed $derivedClass set by setDeriver().
   */
  public function __construct(
    string $id,
    public readonly TranslatableMarkup $label,
    public readonly TranslatableMarkup $description,
    public readonly array $module_dependencies = [],
    private readonly ?string $deriver = NULL,
    public readonly array $inputSchema = [],
    public readonly ?array $outputSchema = NULL,
    public readonly bool $readOnly = FALSE,
    public readonly bool $destructive = TRUE,
    public readonly bool $idempotent = FALSE,
    public readonly bool $openWorld = TRUE,
    public readonly ?string $toolId = NULL,
    public readonly ?string $mcpToolConfigId = NULL,
    ?string $publicName = NULL,
  ) {
    $this->id = $id;
    $this->publicName = $publicName ?? $id;
  }

  /**
   * Sets the plugin provider.
   *
   * PluginDefinitionInterface only requires getProvider(); this setter is
   * present so the attribute can copy the provider onto the runtime
   * definition during get().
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

  /**
   * {@inheritdoc}
   */
  public function getDeriver() {
    return $this->derivedClass ?? $this->deriver;
  }

  /**
   * {@inheritdoc}
   */
  public function setDeriver($deriver) {
    $this->derivedClass = $deriver;
    return $this;
  }

  /**
   * Returns a clone with derivative-specific fields populated.
   *
   * A derivative names itself: the base plugin's label describes the
   * family of tools, not any one of them, so it is never inherited. Every
   * other field a deriver may set per record is optional and a NULL keeps
   * the base value, so a deriver never has to copy the constructor.
   *
   * @param string $derivativeId
   *   The derivative ID; the deriver appends it to the base id with the
   *   wire-safe separator inside this method, so callers pass the bare
   *   derivative key.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup $label
   *   The derivative's own label.
   * @param string|null $toolId
   *   The Tool API tool ID this derivative wraps.
   * @param string|null $mcpToolConfigId
   *   The McpToolConfig entity id this derivative wraps.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup|null $description
   *   Optional description override.
   * @param array|null $inputSchema
   *   Optional inputSchema override.
   * @param array|null $outputSchema
   *   Optional outputSchema override.
   * @param bool|null $readOnly
   *   Optional readOnly flag override.
   * @param bool|null $destructive
   *   Optional destructive flag override.
   * @param bool|null $idempotent
   *   Optional idempotent flag override.
   * @param bool|null $openWorld
   *   Optional openWorld flag override.
   *
   * @return self
   *   A new ToolDefinition with derivative metadata populated.
   */
  public function withDerivative(
    string $derivativeId,
    TranslatableMarkup $label,
    ?string $toolId = NULL,
    ?string $mcpToolConfigId = NULL,
    ?TranslatableMarkup $description = NULL,
    ?array $inputSchema = NULL,
    ?array $outputSchema = NULL,
    ?bool $readOnly = NULL,
    ?bool $destructive = NULL,
    ?bool $idempotent = NULL,
    ?bool $openWorld = NULL,
  ): self {
    $overrides = array_filter([
      'toolId' => $toolId,
      'mcpToolConfigId' => $mcpToolConfigId,
      'description' => $description,
      'inputSchema' => $inputSchema,
      'outputSchema' => $outputSchema,
      'readOnly' => $readOnly,
      'destructive' => $destructive,
      'idempotent' => $idempotent,
      'openWorld' => $openWorld,
    ], static fn (mixed $value): bool => $value !== NULL);
    $id = $this->id . WireSafeDerivativeDiscoveryDecorator::SEPARATOR . $derivativeId;
    return $this->copy([
      'id' => $id,
      'label' => $label,
      'deriver' => NULL,
      'publicName' => $id,
      ...$overrides,
    ]);
  }

  /**
   * Returns a clone with another public name.
   *
   * @param string $publicName
   *   The name MCP clients see for the tool.
   *
   * @return self
   *   A new ToolDefinition with every other field unchanged.
   */
  public function withPublicName(string $publicName): self {
    return $this->copy(['publicName' => $publicName]);
  }

  /**
   * Returns a clone with some constructor arguments changed.
   *
   * The only place that lists every field, so a new field is added here and
   * in the constructor, and every with*() method copies it.
   *
   * @param array<string, mixed> $changes
   *   Constructor arguments to change, keyed by parameter name.
   *
   * @return self
   *   A new ToolDefinition.
   */
  private function copy(array $changes): self {
    $clone = new self(...[
      'id' => $this->id,
      'label' => $this->label,
      'description' => $this->description,
      'module_dependencies' => $this->module_dependencies,
      'deriver' => $this->getDeriver(),
      'inputSchema' => $this->inputSchema,
      'outputSchema' => $this->outputSchema,
      'readOnly' => $this->readOnly,
      'destructive' => $this->destructive,
      'idempotent' => $this->idempotent,
      'openWorld' => $this->openWorld,
      'toolId' => $this->toolId,
      'mcpToolConfigId' => $this->mcpToolConfigId,
      'publicName' => $this->publicName,
      ...$changes,
    ]);
    $clone->setClass($this->getClass());
    $clone->setProvider($this->provider);
    return $clone;
  }

}
