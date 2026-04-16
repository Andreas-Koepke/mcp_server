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

## ToolApi as canonical derivative example

`ToolApi` (`modules/mcp_server_tool_bridge/src/Plugin/Tool/ToolApi.php`) is the bridge's
single plugin; `McpToolConfigDeriver` emits one derivative per enabled `McpToolConfig`
and each derivative carries its own `mcp_tool_name`, `tool_id`, and `description` in
its plugin definition. `getRegistrations()` reads those fields from the derivative's
plugin definition and attaches the backing `McpToolConfig` entity so authorization
subscribers have access to it through `McpOperationDescriptor::configEntity`.
