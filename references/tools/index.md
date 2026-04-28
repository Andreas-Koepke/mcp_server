# Tool System

How MCP tools are defined, configured, and executed.

Core (`mcp_server`) ships the plugin contract only: the `#[Tool]` attribute, the
`ToolPluginInterface`, the `ToolRegistration` DTO, and the `ToolPluginManager`
that discovers them. Core does not ship any tool plugins.

The `mcp_server_tool_bridge` submodule bridges `drupal/tool` tools into MCP. It
owns:

- `Drupal\mcp_server_tool_bridge\Entity\McpToolConfig` -- config entity that
  pairs one Tool API tool with an MCP-facing name/description
- `Drupal\mcp_server_tool_bridge\Plugin\Derivative\McpToolConfigDeriver` -- emits
  one `tool_api.<entity_id>` derivative per enabled `McpToolConfig`
- `Drupal\mcp_server_tool_bridge\Plugin\Tool\ToolApi` -- the `#[Tool]` plugin
  whose derivatives carry the derivative-specific `mcp_tool_name`, `tool_id`,
  and `description` in their plugin definitions
- Admin routes, permissions, forms, and list builder for `McpToolConfig`

### Runtime flow

1. An editor saves an enabled `McpToolConfig` (e.g. entity id `search_nodes`,
   `tool_id = tool_api:node___search`).
2. `McpToolConfigDeriver` emits `tool_api.search_nodes` as a plugin derivative
   whose definition carries the bound Tool API tool id.
3. `ToolPluginManager` iterates every discovered plugin (derivatives included)
   and calls `getRegistration()` on each enabled plugin to collect one
   `ToolRegistration` per plugin/derivative instance.
4. `CustomCallToolHandler` looks up the registration by MCP tool name (the
   encoded plugin ID, e.g. `tool_api.search_nodes`) and calls
   `ToolApi::executeTool()` on that derivative, which resolves the Tool API
   plugin id and delegates execution.

### Invariants

- Core has no dependency on `drupal/tool`. Remove or disable the bridge and
  `ToolPluginManager` simply yields nothing.
- Each derivative is self-describing: its plugin definition carries everything
  `ToolApi` needs to expose a single tool. No runtime lookup by MCP name.
- `McpToolConfig::postSave()` / `::postDelete()` invalidate the
  `mcp_server:discovery` cache tag so the plugin manager picks up changes.

### Sub-topics

- [plugin-contract.md](plugin-contract.md) -- `ToolPluginInterface`, base class,
  attribute, and discovery
- [tool-registration.md](tool-registration.md) -- `ToolRegistration` DTO and the
  registration pipeline
- [tool-api-bridge.md](tool-api-bridge.md) -- `ToolApi` plugin internals and how
  the deriver feeds it
- [tool-configuration.md](tool-configuration.md) -- `McpToolConfig` entity and
  admin UI (now in `mcp_server_tool_bridge`)

See also [../conventions.md](../conventions.md) for cross-cutting conventions
that apply across `mcp_server` plugin managers.
