# Tool System

How MCP tools are defined, configured, and executed.

Core (`mcp_server`) ships the plugin contract and discovery: the `#[Tool]`
attribute (authoring surface) plus the runtime `ToolDefinition` it builds via
`get()`, the `ToolPluginInterface`, the `ToolPluginBase` base class, and the
`ToolPluginManager` that discovers `Plugin/Tool` plugins. A tool plugin is its
own SDK handler, so `CallToolRequest` dispatches straight to its `execute()`.

A module exposes a tool by adding a `#[Tool]` plugin under its
`src/Plugin/Tool/` namespace. Plugins may also use a `deriver` to emit
derivative definitions via `ToolDefinition::withDerivative()` — the
derivative-only `toolId` / `mcpToolConfigId` properties exist for that
purpose. Core ships no tool plugins of its own; bridging `drupal/tool` tools
into MCP is the job of a separate companion project.

### Runtime flow

1. A module ships a `#[Tool]` plugin (or a deriver that emits derivative
   `ToolDefinition` instances via `$base->withDerivative(...)`).
2. `ToolPluginManager::getDefinitions()` returns the typed `ToolDefinition`
   instances keyed by plugin id (base attributes and derivatives both).
3. `McpServerFactory::registerTools()` iterates the typed definitions, creates
   the plugin via `createInstance()`, validates the MCP wire name with the
   `NameValidator` regex, deduplicates names, and registers each plugin with
   the SDK builder via `addTool(handler: $plugin, …)` reading typed
   properties (`->label`, `->description`, `->inputSchema`, `->readOnly`,
   …). The SDK's `ReferenceHandler` then dispatches `CallToolRequest`
   directly to `$plugin->execute()`.

### Invariants

- Core has no dependency on `drupal/tool`. With no tool plugins installed,
  `ToolPluginManager` simply yields nothing.
- Each derivative is self-describing: its `ToolDefinition` carries everything
  needed to expose a single tool. No runtime lookup by MCP name.

### Sub-topics

- [plugin-contract.md](plugin-contract.md) -- `ToolPluginInterface`, base class,
  attribute, and discovery
- [tool-registration.md](tool-registration.md) -- the typed `ToolDefinition`
  contract and the registration pipeline

See also [../conventions.md](../conventions.md) for cross-cutting conventions
that apply across `mcp_server` plugin managers.
