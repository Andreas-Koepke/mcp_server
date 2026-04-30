# Tool Plugin Contract

How to understand and write a tool plugin.

## Discovery

Tool plugins are discovered via `#[Tool]` PHP 8 attributes under `Plugin\Tool`
namespaces. `ToolPluginManager` (`src/Plugin/ToolPluginManager.php`) extends
`DefaultPluginManager`. Cache backend: `mcp_server_tool_plugins`, tag:
`mcp_server:tools`.

The `#[Tool]` attribute is a pure authoring surface that extends
`Drupal\Component\Plugin\Attribute\Plugin`. Its `get(): ToolDefinition`
method constructs a runtime `Drupal\mcp_server\Definition\ToolDefinition`
(`final`, extends `PluginDefinition`, implements
`DerivablePluginDefinitionInterface`). The plugin manager hands the typed
`ToolDefinition` back from `getDefinitions()`. When the attribute declares
a `deriver`, Drupal's `DerivativeDiscoveryDecorator` finds it through
`ToolDefinition::getDeriver()` and emits derivative typed definitions
produced by `withDerivative()`. This split mirrors the `#[EntityType]`
pattern in Drupal core (attribute and runtime definition object are
distinct). See [tool-api-bridge.md](tool-api-bridge.md) for the canonical
deriver example.

## `#[Tool]` attribute parameters

The `#[Tool]` attribute is the canonical authoring surface for static tool
metadata. It accepts the following parameters:

| Parameter | Type | Description |
|-----------|------|-------------|
| `id` | `string` | Plugin ID (required) |
| `label` | `TranslatableMarkup` | Human-readable label (required) |
| `description` | `TranslatableMarkup` | Human-readable description (required) |
| `module_dependencies` | `string[]` | Modules this tool requires |
| `deriver` | `?class-string` | Deriver class for dynamic/derivative plugins |
| `inputSchema` | `array` | JSON Schema describing tool input parameters |
| `outputSchema` | `?array` | JSON Schema describing the structured output |
| `readOnly` | `bool` | Annotation: tool does not modify state (default `false`) |
| `destructive` | `bool` | Annotation: tool may cause irreversible side-effects (default `true`) |
| `idempotent` | `bool` | Annotation: repeated calls with same args have same effect (default `false`) |
| `openWorld` | `bool` | Annotation: tool may interact with external systems (default `true`) |

`outputSchema`, `readOnly`, `destructive`, `idempotent`, and `openWorld`
propagate directly to the MCP `tools/list` wire response via the typed
`ToolDefinition` properties read in `McpServerFactory::registerTools()`.

## Interface

`ToolPluginInterface` (`src/Plugin/ToolPluginInterface.php`):

```php
interface ToolPluginInterface
  extends PluginInspectionInterface, RuntimeToolHandlerInterface
{
  getTitle(): TranslatableMarkup;
  getDescription(): ?TranslatableMarkup;
  getDependencies(): array;           // module machine names required
  checkAccess(AccountInterface $account): AccessResultInterface;
  checkToolAccess(string $toolId, AccountInterface $account): AccessResultInterface;
  getConfiguration(): array;
  setConfiguration(array $configuration): void;
  isEnabled(): bool;
}
```

The plugin acts as the SDK's `RuntimeToolHandlerInterface` directly; there is
no separate registration DTO. Plugin metadata flows through the typed
`ToolDefinition` exposed by `$this->pluginDefinition` in the base class.

## Base class

`ToolPluginBase` (`src/Plugin/ToolPluginBase.php`) extends `PluginBase`,
implements `ContainerFactoryPluginInterface`. Injects `$currentUser` and
provides defaults for access checks, configuration, and form methods. Reads
`$this->pluginDefinition->label`, `->description`, and
`->module_dependencies` directly; does not maintain any parallel registration
object.

## Lookup

- `ToolPluginManager::getDefinitions()` -- returns `array<string, ToolDefinition>`
  (base attributes and derivatives both).
- `ToolPluginManager::createInstance($id)` -- instantiates a plugin from its
  typed definition.

`getAllTools()`, `getTool()`, `getRegistrations()`, `parseToolId()`, and the
`ToolRegistration` DTO no longer exist. The encoded plugin ID is the sole
wire identifier and the typed `ToolDefinition` is the sole metadata carrier.
