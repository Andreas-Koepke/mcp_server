# Tool Plugin Contract

How to understand and write a tool plugin.

## Discovery

Tool plugins are discovered via `#[Tool]` PHP 8 attributes under `Plugin\Tool` namespaces.
`ToolPluginManager` (`src/Plugin/ToolPluginManager.php`) extends `DefaultPluginManager`.
Cache backend: `mcp_server_tool_plugins`, tag: `mcp_server:tools`.

The `#[Tool]` attribute accepts an optional `deriver` class that implements
`DeriverInterface`. When present, `DefaultPluginManager` wraps discovery with
`ContainerDerivativeDiscoveryDecorator` automatically; `ToolPluginManager` does not
override discovery. See [tool-api-bridge.md](tool-api-bridge.md) for the canonical
deriver example.

## `#[Tool]` attribute parameters

The `#[Tool]` attribute is the canonical authoring surface for static tool metadata.
It accepts the following parameters:

| Parameter | Type | Description |
|-----------|------|-------------|
| `id` | `string` | Plugin ID (required) |
| `title` | `string` | Human-readable plugin title (required) |
| `description` | `?string` | Human-readable description shown in `tools/list` |
| `deriver` | `?string` | Deriver class for dynamic/derivative plugins |
| `inputSchema` | `array` | JSON Schema describing tool input parameters |
| `outputSchema` | `array` | JSON Schema describing the structured output |
| `readOnly` | `bool` | Annotation: tool does not modify state (default `false`) |
| `destructive` | `bool` | Annotation: tool may cause irreversible side-effects (default `true`) |
| `idempotent` | `bool` | Annotation: repeated calls with same args have same effect (default `false`) |
| `openWorld` | `bool` | Annotation: tool may interact with external systems (default `true`) |

`outputSchema`, `readOnly`, `destructive`, `idempotent`, and `openWorld` propagate
directly to the MCP `tools/list` wire response.

## Interface

`ToolPluginInterface` (`src/Plugin/ToolPluginInterface.php`):

```php
interface ToolPluginInterface {
  getTitle(): TranslatableMarkup;
  getDescription(): ?TranslatableMarkup;
  getDependencies(): array;           // module machine names required
  getRegistration(): ToolRegistration; // single DTO for this plugin/derivative
  executeTool(?ToolRegistration $registration, string $toolId, array $arguments, ?ClientGateway $gateway): array;
  checkAccess(AccountInterface $account): AccessResultInterface;
  checkToolAccess(string $toolId, AccountInterface $account): AccessResultInterface;
  isEnabled(): bool;
}
```

Each plugin (or derivative) returns exactly one `ToolRegistration` from `getRegistration()`.
The MCP wire name is the encoded plugin ID (e.g. `echo`, `tool_api.search_nodes`).

`getTools()` and `getRegistrations()` (plural) have been removed. See [CHANGELOG.md](../../CHANGELOG.md).

See [tool-registration.md](tool-registration.md) for the `ToolRegistration` DTO details.

## Base class

`ToolPluginBase` (`src/Plugin/ToolPluginBase.php`) extends `PluginBase`, implements
`ContainerFactoryPluginInterface`. Injects `$currentUser` and provides defaults for
access checks, configuration, form methods, and `getRegistration()`.

## Lookup

- `getRegistrations(): iterable` -- yields one `ToolRegistration` per enabled plugin/derivative instance from `ToolPluginManager`

`getAllTools()`, `getTool()`, and `parseToolId()` no longer exist. The composite
`plugin_id:tool_id` key format has been removed; the encoded plugin ID is now the
sole wire identifier.
