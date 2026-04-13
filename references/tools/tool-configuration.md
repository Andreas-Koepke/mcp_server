# Tool Configuration

How tools are configured for MCP exposure via admin UI.

`McpToolConfig` (`src/Entity/McpToolConfig.php`) is a config entity that maps an MCP tool
name to a Tool API tool and controls its authentication requirements.

## Fields

| Field | Type | Purpose |
|-------|------|---------|
| `id` | string | Machine name |
| `mcp_tool_name` | string | Name exposed to MCP clients |
| `tool_id` | string | Tool API reference (`plugin_id:tool_id`) |
| `description` | ?string | Optional description override |
| `authentication_mode` | string | `required`, `optional`, or `disabled` |
| `scopes` | array | Required OAuth2 scope names |
| `status` | bool | Enabled/disabled |

## Admin UI

Routes under `/admin/config/services/mcp-server/tools`.
Form: `McpToolConfigForm`. List builder: `McpToolConfigListBuilder`.
Permission: `administer mcp tool configurations`.

## Cache invalidation

`postSave()` and `postDelete()` invalidate `mcp_server:discovery`.

## Bridge resolution

`McpBridgeService` (`src/McpBridgeService.php`) loads enabled `McpToolConfig` entities,
resolves each to its tool plugin definition, and serves them to the SDK. It also handles
execution by routing MCP tool names to their configured plugin + tool ID.
