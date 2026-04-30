# Tool Configuration

How tools are configured for MCP exposure via admin UI.

`McpToolConfig`
(`modules/mcp_server_tool_bridge/src/Entity/McpToolConfig.php`) is a config entity
that maps an MCP tool name to a Tool API tool. It lives in the
`mcp_server_tool_bridge` submodule; core has no dependency on it.

## Fields

| Field | Type | Purpose |
|-------|------|---------|
| `id` | string | Machine name |
| `mcp_tool_name` | string | Name exposed to MCP clients |
| `tool_id` | string | Tool API reference (`plugin_id:tool_id`) |
| `description` | ?string | Optional description override |
| `status` | bool | Enabled/disabled |

Per-tool OAuth fields (`authentication_mode`, `scopes`) are intentionally absent. Those
will return in the `mcp_server_oauth` submodule. See
[../auth/tool-authentication.md](../auth/tool-authentication.md).

## Admin UI

Routes under `/admin/config/services/mcp-server/tools` (provided by
`mcp_server_tool_bridge.routing.yml`).
Form: `Drupal\mcp_server_tool_bridge\Form\McpToolConfigForm`.
List builder: `Drupal\mcp_server_tool_bridge\McpToolConfigListBuilder`.
Permission: `administer mcp tool configurations`.

## Cache invalidation

`McpToolConfig::postSave()` and `::postDelete()` invalidate `mcp_server:discovery`,
which drops the `ToolPluginManager`'s cached derivative definitions.

## Registration resolution

`McpToolConfigDeriver` loads enabled `McpToolConfig` entities and emits one
`tool_api.<entity_id>` derivative per entity. Each derivative is a typed
`ToolDefinition` produced by `$base->withDerivative(toolId: …,
mcpToolConfigId: …, description: …, inputSchema: …, …)`. The derivative's
`toolId` and `mcpToolConfigId` typed properties are the only metadata
carried beyond the base attribute. `ToolPluginManager::getDefinitions()`
returns the typed definitions and `McpServerFactory::registerTools()`
consumes them directly. See [tool-registration.md](tool-registration.md)
and [tool-api-bridge.md](tool-api-bridge.md) for the full pipeline.
