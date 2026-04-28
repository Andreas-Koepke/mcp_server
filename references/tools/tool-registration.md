# Tool Registration

How tool plugins produce structured registrations for the MCP server catalogue.

## ToolRegistration DTO

`ToolRegistration` (`src/Plugin/ToolRegistration.php`) is an immutable data object that
describes a single MCP tool for SDK registration.

| Field | Type | Description |
|-------|------|-------------|
| `mcpName` | `string` | MCP wire tool name — the encoded plugin ID (e.g. `tool_api.my_tool`) |
| `description` | `string` | Human-readable tool description |
| `inputSchema` | `array` | JSON Schema describing input parameters |
| `outputSchema` | `array` | JSON Schema describing the structured output (empty = unspecified) |
| `annotations` | `array` | MCP annotations: `readOnly`, `destructive`, `idempotent`, `openWorld` |
| `pluginId` | `string` | The owning tool plugin ID |
| `configEntity` | `?ConfigEntityInterface` | Optional backing config entity |

## ToolPluginInterface::getRegistration()

Each tool plugin (or derivative) implements `getRegistration(): ToolRegistration`.
One plugin/derivative instance maps to exactly one registration. The registration
carries all metadata needed for SDK registration and authorization (including the
optional config entity reference).

`getRegistrations()` (plural) has been removed. `ToolPluginManager` calls
`getRegistration()` on each discovered plugin instance to aggregate the catalogue.

## ToolPluginBase default implementation

The base class provides a default `getRegistration()` that builds a `ToolRegistration`
from the plugin's `#[Tool]` attribute metadata, using the encoded plugin ID as
`mcpName`:

```php
public function getRegistration(): ToolRegistration {
    $definition = $this->getPluginDefinition();
    return new ToolRegistration(
        mcpName: $this->getPluginId(),
        description: (string) ($definition['description'] ?? ''),
        inputSchema: $definition['inputSchema'] ?? [],
        outputSchema: $definition['outputSchema'] ?? [],
        annotations: [
            'readOnly'    => $definition['readOnly'] ?? FALSE,
            'destructive' => $definition['destructive'] ?? TRUE,
            'idempotent'  => $definition['idempotent'] ?? FALSE,
            'openWorld'   => $definition['openWorld'] ?? TRUE,
        ],
        pluginId: $this->getPluginId(),
    );
}
```

## ToolPluginManager aggregation

`ToolPluginManager` iterates all enabled plugin/derivative instances, calls
`getRegistration()` on each, and yields the results. Duplicate `mcpName` values are
deduplicated: the first registration wins and a warning is logged for collisions.

## ToolApi as canonical derivative example

`ToolApi` (`modules/mcp_server_tool_bridge/src/Plugin/Tool/ToolApi.php`) is the bridge's
single plugin; `McpToolConfigDeriver` emits one derivative per enabled `McpToolConfig`
and each derivative carries its own `tool_id` and `description` in its plugin definition.
`getRegistration()` reads those fields from the derivative's plugin definition, sets
`mcpName` to the encoded derivative plugin ID (e.g. `tool_api.search_nodes`), and
attaches the backing `McpToolConfig` entity so authorization subscribers have access
to it through `McpOperationDescriptor::configEntity`.
