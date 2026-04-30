# Tool System

How MCP tools are defined, configured, and executed.

Core (`mcp_server`) ships the plugin contract only: the `#[Tool]` attribute
(authoring surface) plus the runtime `ToolDefinition` it builds via `get()`,
the `ToolPluginInterface`, and the `ToolPluginManager` that discovers them.
Core does not ship any tool plugins.

The `mcp_server_tool_bridge` submodule bridges `drupal/tool` tools into MCP. It
owns:

- `Drupal\mcp_server_tool_bridge\Entity\McpToolConfig` -- config entity that
  pairs one Tool API tool with an MCP-facing name/description
- `Drupal\mcp_server_tool_bridge\Plugin\Derivative\McpToolConfigDeriver` -- emits
  one `tool_api.<entity_id>` derivative per enabled `McpToolConfig` by cloning
  the base `ToolDefinition` via `withDerivative()`
- `Drupal\mcp_server_tool_bridge\Plugin\Tool\ToolApi` -- the `#[Tool]` plugin
  whose derivatives carry the derivative-specific `toolId` and
  `mcpToolConfigId` as typed properties on the plugin definition
- Admin routes, permissions, forms, and list builder for `McpToolConfig`

### Runtime flow

1. An editor saves an enabled `McpToolConfig` (e.g. entity id `search_nodes`,
   `tool_id = tool_api:node___search`).
2. `McpToolConfigDeriver` emits `tool_api.search_nodes` as a plugin derivative.
   The derivative is a `ToolDefinition` produced by
   `$base->withDerivative(derivativeId: …, toolId: …, mcpToolConfigId: …, …)`.
3. `ToolPluginManager::getDefinitions()` returns the typed `ToolDefinition`
   instances keyed by plugin id (base attributes and derivatives both).
4. `McpServerFactory::registerTools()` iterates the typed definitions, creates
   the plugin via `createInstance()`, validates the MCP wire name with the
   `NameValidator` regex, deduplicates names, and registers each plugin with
   the SDK builder via `addTool(handler: $plugin, …)` reading typed
   properties (`->label`, `->description`, `->inputSchema`, `->readOnly`,
   …). The SDK's `ReferenceHandler` then dispatches `CallToolRequest`
   directly to `$plugin->execute()`.

### Invariants

- Core has no dependency on `drupal/tool`. Remove or disable the bridge and
  `ToolPluginManager` simply yields nothing.
- Each derivative is self-describing: its `ToolDefinition` carries everything
  `ToolApi` needs to expose a single tool. No runtime lookup by MCP name.
- `McpToolConfig::postSave()` / `::postDelete()` invalidate the
  `mcp_server:discovery` cache tag so the plugin manager picks up changes.

### Sub-topics

- [plugin-contract.md](plugin-contract.md) -- `ToolPluginInterface`, base class,
  attribute, and discovery
- [tool-registration.md](tool-registration.md) -- the typed `ToolDefinition`
  contract and the registration pipeline
- [tool-api-bridge.md](tool-api-bridge.md) -- `ToolApi` plugin internals and how
  the deriver feeds it
- [tool-configuration.md](tool-configuration.md) -- `McpToolConfig` entity and
  admin UI (now in `mcp_server_tool_bridge`)

See also [../conventions.md](../conventions.md) for cross-cutting conventions
that apply across `mcp_server` plugin managers.
