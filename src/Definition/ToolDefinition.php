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
  ) {
    $this->id = $id;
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
   * Gets the dependencies this definition declares, keyed by type.
   *
   * The shape of DependentPluginDefinitionInterface::getConfigDependencies()
   * without the interface: its setter cannot be honored by an immutable
   * definition. Consumed by McpServer::calculateDependencies(), so a server
   * listing this tool depends on the modules the tool declared, not only
   * its provider. Derivers that wrap config entities should extend this
   * with 'config' dependencies when they gain a mechanism to declare them.
   *
   * @return array<string, list<string>>
   *   Dependency names keyed by type ('module', 'config'). A new type here
   *   needs a matching prune branch in McpServer::onDependencyRemoval().
   */
  public function getConfigDependencies(): array {
    return $this->module_dependencies === []
      ? []
      : ['module' => $this->module_dependencies];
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
  ): self {
    $clone = new self(
      id: $this->id . WireSafeDerivativeDiscoveryDecorator::SEPARATOR . $derivativeId,
      label: $label,
      description: $description ?? $this->description,
      module_dependencies: $this->module_dependencies,
      deriver: NULL,
      inputSchema: $inputSchema ?? $this->inputSchema,
      outputSchema: $outputSchema ?? $this->outputSchema,
      readOnly: $readOnly ?? $this->readOnly,
      destructive: $destructive ?? $this->destructive,
      idempotent: $idempotent ?? $this->idempotent,
      openWorld: $this->openWorld,
      toolId: $toolId ?? $this->toolId,
      mcpToolConfigId: $mcpToolConfigId ?? $this->mcpToolConfigId,
    );
    $clone->setClass($this->getClass());
    $clone->setProvider($this->provider);
    return $clone;
  }

}
