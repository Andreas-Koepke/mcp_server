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

## Interface

`ToolPluginInterface` (`src/Plugin/ToolPluginInterface.php`):

```php
interface ToolPluginInterface {
  getTitle(): TranslatableMarkup;
  getDescription(): ?TranslatableMarkup;
  getDependencies(): array;        // module machine names required
  getTools(): array;               // tool definitions this plugin provides
  getRegistrations(): iterable;    // yields ToolRegistration DTOs
  executeTool(?ToolRegistration $registration, string $toolId, array $arguments, ?ClientGateway $gateway): array;
  checkAccess(AccountInterface $account): AccessResultInterface;
  checkToolAccess(string $toolId, AccountInterface $account): AccessResultInterface;
  isEnabled(): bool;
}
```

Each tool definition from `getTools()` has: `id`, `name`, `description`, `inputSchema`,
`destructive`, `readOnly`, `idempotent`, `openWorld`.

See [tool-registration.md](tool-registration.md) for the `getRegistrations()` contract
and `ToolRegistration` DTO details.

## Base class

`ToolPluginBase` (`src/Plugin/ToolPluginBase.php`) extends `PluginBase`, implements
`ContainerFactoryPluginInterface`. Injects `$currentUser` and provides defaults for
access checks, configuration, form methods, and `getRegistrations()`.

## Lookup

- `getAllTools(): array` -- all tools from all plugins, keyed by `plugin_id:tool_id`
- `getTool(string $fullToolId): ?array` -- single lookup by composite ID
- `parseToolId(string $fullToolId): ?array{plugin_id, tool_id}` -- splits the ID
- `getRegistrations(): iterable` -- yields deduplicated `ToolRegistration` DTOs from all enabled plugins
