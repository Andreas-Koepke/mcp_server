# Tool Registration

How tool plugins produce structured registrations for the MCP server catalogue.

## ToolRegistration DTO

`ToolRegistration` (`src/Plugin/ToolRegistration.php`) is an immutable data object that
describes a single MCP tool for SDK registration.

| Field | Type | Description |
|-------|------|-------------|
| `mcpName` | `string` | MCP-visible tool name (e.g., `tool_api:my_tool`) |
| `description` | `string` | Human-readable tool description |
| `inputSchema` | `array` | JSON Schema describing input parameters |
| `pluginId` | `string` | The owning tool plugin ID |
| `configEntity` | `?ConfigEntityInterface` | Optional backing config entity |

## ToolPluginInterface::getRegistrations()

Each tool plugin implements `getRegistrations(): iterable<ToolRegistration>`. Multi-tool
plugins yield one registration per tool. The registrations carry all metadata needed for
SDK registration and authorization (including the optional config entity reference).

## ToolPluginBase default implementation

The base class provides a default `getRegistrations()` that iterates `getTools()` and
yields a `ToolRegistration` for each, using `pluginId:toolId` as the `mcpName`:

```php
public function getRegistrations(): iterable {
    foreach ($this->getTools() as $tool) {
        yield new ToolRegistration(
            mcpName: $this->getPluginId() . ':' . $tool['id'],
            description: $tool['description'] ?? '',
            inputSchema: $tool['inputSchema'] ?? [],
            pluginId: $this->getPluginId(),
        );
    }
}
```

## ToolPluginManager::getRegistrations()

The manager aggregates registrations from all enabled plugins via
`getRegistrations(): iterable<ToolRegistration>`. It iterates all plugin definitions,
instantiates each, checks `isEnabled()`, and yields their registrations. Duplicate
`mcpName` values are deduplicated: the first registration wins and a warning is logged
for collisions.

## ToolApi as canonical multi-tool example

`ToolApi` (`src/Plugin/Tool/ToolApi.php`) overrides `getRegistrations()` to load enabled
`McpToolConfig` entities directly. Each entity maps to a Tool API tool definition. The
override attaches the `McpToolConfig` entity to the `ToolRegistration`, making it
available to authorization subscribers (e.g., for reading `authentication_mode` and
required scopes).
